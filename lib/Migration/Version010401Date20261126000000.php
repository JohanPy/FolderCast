<?php

declare(strict_types=1);

namespace OCA\FolderCast\Migration;

use OCP\Migration\BigIntMigration;

/**
 * Upgrade folder_id column to bigint to match Nextcloud oc_filecache.fileid.
 *
 * @psalm-suppress UnusedClass
 */
class Version010401Date20261126000000 extends BigIntMigration
{
    /**
     * @return array<string, string[]>
     */
    protected function getColumnsByTable(): array
    {
        return [
            'foldercast_feeds' => ['folder_id'],
        ];
    }
}
