<?php

declare(strict_types=1);

namespace OCA\FolderCast\Tests\Unit\Listener;

use OCA\FolderCast\Db\Feed;
use OCA\FolderCast\Db\FeedMapper;
use OCA\FolderCast\Listener\BeforeUserDeletedListener;
use OCA\FolderCast\Service\FeedService;
use OCP\EventDispatcher\Event;
use OCP\IUser;
use OCP\User\Events\BeforeUserDeletedEvent;
use PHPUnit\Framework\TestCase;

final class BeforeUserDeletedListenerTest extends TestCase
{
    public function testHandleDeletesAllUserFeedsAndClearsCache(): void
    {
        $mapper = $this->createMock(FeedMapper::class);
        $feedService = $this->createMock(FeedService::class);

        $user = $this->createMock(IUser::class);
        $user->method('getUID')->willReturn('alice');

        $feed1 = new Feed();
        $feed1->setId(1);
        $feed1->setUserId('alice');
        $feed1->setToken('tok-1');

        $feed2 = new Feed();
        $feed2->setId(2);
        $feed2->setUserId('alice');
        $feed2->setToken('tok-2');

        $mapper->expects($this->once())
            ->method('findByUserId')
            ->with('alice')
            ->willReturn([$feed1, $feed2]);

        $feedService->expects($this->exactly(2))
            ->method('clearCache')
            ->willReturnCallback(function (string $token): void {
                $this->assertContains($token, ['tok-1', 'tok-2']);
            });

        $mapper->expects($this->exactly(2))
            ->method('delete')
            ->willReturnCallback(function (Feed $feed) use ($feed1, $feed2): Feed {
                $this->assertContains($feed, [$feed1, $feed2]);
                return $feed;
            });

        $listener = new BeforeUserDeletedListener($mapper, $feedService);
        $listener->handle(new BeforeUserDeletedEvent($user));
    }

    public function testHandleIgnoresOtherEvents(): void
    {
        $mapper = $this->createMock(FeedMapper::class);
        $feedService = $this->createMock(FeedService::class);
        $mapper->expects($this->never())->method('findByUserId');

        $listener = new BeforeUserDeletedListener($mapper, $feedService);
        $listener->handle($this->createMock(Event::class));
    }
}
