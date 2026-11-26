<?php

declare(strict_types=1);

namespace OCA\FolderCast\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Add index on user_id and drop unused metadata_override column.
 *
 * @psalm-suppress UnusedClass
 */
class Version010402Date20261126000001 extends SimpleMigrationStep
{
    /**
     * @param IOutput $output
     * @param Closure $schemaClosure
     * @param array $options
     */
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('foldercast_feeds')) {
            $table = $schema->getTable('foldercast_feeds');

            if (!$table->hasIndex('foldercast_user_idx')) {
                $table->addIndex(['user_id'], 'foldercast_user_idx');
            }

            if ($table->hasColumn('metadata_override')) {
                $table->dropColumn('metadata_override');
            }
        }

        return $schema;
    }
}
