<?php

declare(strict_types=1);

namespace OCA\FolderCast\Listener;

use OCA\FolderCast\Db\FeedMapper;
use OCA\FolderCast\Service\FeedService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\BeforeUserDeletedEvent;

/**
 * Remove all FolderCast feeds and cached XML when a Nextcloud user is deleted.
 *
 * @implements IEventListener<BeforeUserDeletedEvent>
 */
class BeforeUserDeletedListener implements IEventListener
{
    private FeedMapper $mapper;
    private FeedService $feedService;

    public function __construct(FeedMapper $mapper, FeedService $feedService)
    {
        $this->mapper = $mapper;
        $this->feedService = $feedService;
    }

    public function handle(Event $event): void
    {
        if (!($event instanceof BeforeUserDeletedEvent)) {
            return;
        }

        $uid = $event->getUser()->getUID();
        $feeds = $this->mapper->findByUserId($uid);
        foreach ($feeds as $feed) {
            $this->feedService->clearCache($feed->getToken());
            $this->mapper->delete($feed);
        }
    }
}
