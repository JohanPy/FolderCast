<?php

declare(strict_types=1);

namespace OCA\FolderCast\AppInfo;

use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\FolderCast\Listener\BeforeUserDeletedListener;
use OCA\FolderCast\Listener\LoadAdditionalScriptsListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\User\Events\BeforeUserDeletedEvent;

class Application extends App implements IBootstrap
{
    public const APP_ID = 'foldercast';

    /** @psalm-suppress PossiblyUnusedMethod */
    public function __construct()
    {
        parent::__construct(self::APP_ID);
    }

    public function register(IRegistrationContext $context): void
    {
        /** @psalm-suppress UndefinedClass, MixedArgument, InvalidArgument */
        $context->registerEventListener(
            LoadAdditionalScriptsEvent::class,
            LoadAdditionalScriptsListener::class
        );
        $context->registerEventListener(
            BeforeUserDeletedEvent::class,
            BeforeUserDeletedListener::class
        );
    }

    public function boot(IBootContext $context): void
    {
    }
}
