<?php

declare(strict_types=1);

namespace OCA\FolderCast\Controller;

use OCA\FolderCast\Http\RangeStreamResponse;
use OCA\FolderCast\Service\FeedService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

class FeedController extends Controller
{
    private const MIME_MAP = [
        'mp3' => 'audio/mpeg',
        'm4a' => 'audio/mp4',
        'm4b' => 'audio/mp4',
        'aac' => 'audio/aac',
        'ogg' => 'audio/ogg',
        'oga' => 'audio/ogg',
        'opus' => 'audio/opus',
        'flac' => 'audio/flac',
        'wav' => 'audio/wav',
        'mp4' => 'video/mp4',
        'm4v' => 'video/mp4',
    ];

    private FeedService $service;
    private LoggerInterface $logger;

    public function __construct(
        string $appName,
        IRequest $request,
        FeedService $service,
        LoggerInterface $logger
    ) {
        parent::__construct($appName, $request);
        $this->service = $service;
        $this->logger = $logger;
    }

    /**
     * Build a bodyless response with identical headers for HTTP HEAD requests.
     *
     * @param Http::STATUS_* $status
     * @param array<string, string> $headers
     */
    private function buildHeadResponse(int $status, array $headers): Response
    {
        $response = new Response();
        $response->setStatus($status);
        foreach ($headers as $name => $value) {
            $response->addHeader($name, $value);
        }
        return $response;
    }

    private function isHeadRequest(): bool
    {
        return strtoupper($this->request->getMethod()) === 'HEAD';
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[PublicPage]
    public function show(string $token): Response
    {
        try {
            $xml = $this->service->getFeed($token);

            $etag = '"' . md5($xml) . '"';
            $ifNoneMatch = $this->request->getHeader('If-None-Match');
            if (trim($ifNoneMatch) !== '' && str_contains($ifNoneMatch, md5($xml))) {
                $response = new Response();
                $response->setStatus(Http::STATUS_NOT_MODIFIED);
                $response->addHeader('ETag', $etag);
                return $response;
            }

            $headers = [
                'Content-Type' => 'application/rss+xml; charset=utf-8',
                'Content-Length' => (string) strlen($xml),
                'Content-Disposition' => 'inline; filename="feed.xml"',
                'X-Content-Type-Options' => 'nosniff',
                'ETag' => $etag,
            ];

            if ($this->isHeadRequest()) {
                return $this->buildHeadResponse(Http::STATUS_OK, $headers);
            }

            $stream = fopen('php://temp', 'r+');
            fwrite($stream, $xml);
            rewind($stream);

            $response = new StreamResponse($stream);
            foreach ($headers as $name => $value) {
                $response->addHeader($name, $value);
            }

            return $response;
        } catch (DoesNotExistException $e) {
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error('Error rendering feed {token}: ' . $e->getMessage(), [
                'token' => $token,
                'exception' => $e,
            ]);
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        }
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[PublicPage]
    public function download(string $token, int $fileId): Response
    {
        try {
            $file = $this->service->getFile($token, $fileId);
            if (!$file) {
                return new DataResponse([], Http::STATUS_NOT_FOUND);
            }

            $size = (int) $file->getSize();
            $mime = $file->getMimeType();
            $fileName = $file->getName();
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($mime === 'application/octet-stream' || empty($mime)) {
                $mime = self::MIME_MAP[$ext] ?? 'audio/mpeg';
            }

            $asciiName = preg_replace('/["\r\n]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $fileName) ?: 'episode');
            $encodedName = rawurlencode($fileName);
            $disposition = sprintf('inline; filename="%s"; filename*=UTF-8\'\'%s', $asciiName, $encodedName);

            $fileEtag = $file->getEtag();
            $etag = !empty($fileEtag) ? '"' . $fileEtag . '"' : null;
            $mtime = $file->getMTime();
            $lastModified = gmdate('D, d M Y H:i:s \G\M\T', $mtime);

            $rangeHeader = $this->request->getHeader('Range');
            $ifNoneMatch = $this->request->getHeader('If-None-Match');

            if (trim($rangeHeader) === '' && $etag !== null && trim($ifNoneMatch) !== '' && str_contains($ifNoneMatch, $fileEtag)) {
                $response = new Response();
                $response->setStatus(Http::STATUS_NOT_MODIFIED);
                $response->addHeader('ETag', $etag);
                return $response;
            }

            $parsedRange = RangeStreamResponse::parseRange($rangeHeader, $size);

            if ($parsedRange === false) {
                $response = new Response();
                $response->setStatus(Http::STATUS_REQUEST_RANGE_NOT_SATISFIABLE);
                $response->addHeader('Content-Range', 'bytes */' . $size);
                $response->addHeader('Accept-Ranges', 'bytes');
                return $response;
            }

            $headers = [
                'Content-Type' => $mime,
                'Accept-Ranges' => 'bytes',
                'Content-Disposition' => $disposition,
                'Last-Modified' => $lastModified,
                'Pragma' => 'public',
            ];
            if ($etag !== null) {
                $headers['ETag'] = $etag;
            }

            if ($parsedRange === null) {
                $status = Http::STATUS_OK;
                $start = 0;
                $length = $size;
                $headers['Content-Length'] = (string) $size;
            } else {
                [$start, $end] = $parsedRange;
                $status = Http::STATUS_PARTIAL_CONTENT;
                $length = $end - $start + 1;
                $headers['Content-Range'] = sprintf('bytes %d-%d/%d', $start, $end, $size);
                $headers['Content-Length'] = (string) $length;
            }

            if ($this->isHeadRequest()) {
                return $this->buildHeadResponse($status, $headers);
            }

            $stream = $file->fopen('rb');
            if ($stream === false || !is_resource($stream)) {
                return new DataResponse([], Http::STATUS_NOT_FOUND);
            }

            $response = new RangeStreamResponse($stream, $start, $length, $status);
            foreach ($headers as $name => $value) {
                $response->addHeader($name, $value);
            }

            return $response;
        } catch (DoesNotExistException $e) {
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error('Error downloading file {fileId}: ' . $e->getMessage(), [
                'fileId' => $fileId,
                'exception' => $e,
            ]);
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        }
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[PublicPage]
    public function logo(string $token): Response
    {
        try {
            $file = $this->service->getLogoFile($token);
            if (!$file) {
                return new DataResponse([], Http::STATUS_NOT_FOUND);
            }

            $fileEtag = $file->getEtag();
            $etag = !empty($fileEtag) ? '"' . $fileEtag . '"' : null;
            $ifNoneMatch = $this->request->getHeader('If-None-Match');
            if ($etag !== null && trim($ifNoneMatch) !== '' && str_contains($ifNoneMatch, $fileEtag)) {
                $response = new Response();
                $response->setStatus(Http::STATUS_NOT_MODIFIED);
                $response->addHeader('ETag', $etag);
                return $response;
            }

            $headers = [
                'Content-Type' => $file->getMimeType(),
                'Content-Length' => (string) $file->getSize(),
                'Cache-Control' => 'public, max-age=86400',
                'Pragma' => 'public',
            ];
            if ($etag !== null) {
                $headers['ETag'] = $etag;
            }

            if ($this->isHeadRequest()) {
                return $this->buildHeadResponse(Http::STATUS_OK, $headers);
            }

            $stream = $file->fopen('rb');
            if ($stream === false || !is_resource($stream)) {
                return new DataResponse([], Http::STATUS_NOT_FOUND);
            }

            $response = new StreamResponse($stream);
            foreach ($headers as $name => $value) {
                $response->addHeader($name, $value);
            }
            return $response;
        } catch (DoesNotExistException $e) {
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error('Error serving logo for {token}: ' . $e->getMessage(), [
                'token' => $token,
                'exception' => $e,
            ]);
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        }
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[PublicPage]
    public function cover(string $token, int $fileId): Response
    {
        try {
            $cover = $this->service->getCover($token, $fileId);
            if (!$cover) {
                return new DataResponse([], Http::STATUS_NOT_FOUND);
            }

            $coverHash = md5($cover['data']);
            $etag = '"' . $coverHash . '"';
            $ifNoneMatch = $this->request->getHeader('If-None-Match');
            if (trim($ifNoneMatch) !== '' && str_contains($ifNoneMatch, $coverHash)) {
                $response = new Response();
                $response->setStatus(Http::STATUS_NOT_MODIFIED);
                $response->addHeader('ETag', $etag);
                return $response;
            }

            $headers = [
                'Content-Type' => $cover['mime'],
                'Content-Length' => (string) strlen($cover['data']),
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=86400',
                'Pragma' => 'public',
            ];

            if ($this->isHeadRequest()) {
                return $this->buildHeadResponse(Http::STATUS_OK, $headers);
            }

            $stream = fopen('php://temp', 'r+');
            fwrite($stream, $cover['data']);
            rewind($stream);

            $response = new StreamResponse($stream);
            foreach ($headers as $name => $value) {
                $response->addHeader($name, $value);
            }
            return $response;
        } catch (DoesNotExistException $e) {
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error('Error serving cover for {fileId}: ' . $e->getMessage(), [
                'fileId' => $fileId,
                'exception' => $e,
            ]);
            return new DataResponse([], Http::STATUS_NOT_FOUND);
        }
    }
}
