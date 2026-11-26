<?php

declare(strict_types=1);

namespace OC\Hooks {
    interface Emitter
    {
    }
}

namespace OCA\Files\Event {
    use OCP\EventDispatcher\Event;

    class LoadAdditionalScriptsEvent extends Event
    {
    }
}

namespace Doctrine\DBAL\Types {
    class Type
    {
        public static function getType(string $name): self
        {
            return new self();
        }

        public function getName(): string
        {
            return '';
        }
    }

    final class Types
    {
        public const BIGINT = 'bigint';
    }
}

namespace Doctrine\DBAL\Schema {
    use Doctrine\DBAL\Types\Type;

    class Column
    {
        public function getType(): Type
        {
            return new Type();
        }

        public function setType(Type $type): self
        {
            return $this;
        }

        /** @param array<string, mixed> $options */
        public function setOptions(array $options): self
        {
            return $this;
        }
    }

    class Table
    {
        /** @param array<string, mixed> $options */
        public function addColumn(string $name, string $typeName, array $options = []): Column
        {
            return new Column();
        }

        public function hasColumn(string $name): bool
        {
            return false;
        }

        public function getColumn(string $name): Column
        {
            return new Column();
        }

        public function dropColumn(string $name): self
        {
            return $this;
        }

        /** @param string[] $columnNames */
        public function setPrimaryKey(array $columnNames, ?string $indexName = null): self
        {
            return $this;
        }

        /**
         * @param string[] $columnNames
         * @param string[] $flags
         * @param array<string, mixed> $options
         */
        public function addIndex(array $columnNames, ?string $indexName = null, array $flags = [], array $options = []): self
        {
            return $this;
        }

        /**
         * @param string[] $columnNames
         * @param array<string, mixed> $options
         */
        public function addUniqueIndex(array $columnNames, ?string $indexName = null, array $options = []): self
        {
            return $this;
        }

        public function hasIndex(string $name): bool
        {
            return false;
        }
    }
}
