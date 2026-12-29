<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use App\Engine\Extensions\ExtensionTableName;

/**
 * What the migrations of an extension changed in a database, held against what they may change: only tables, sequences
 * and indexes of its own, with what belongs to those tables.
 */
final readonly class ShapeChange
{
    /**
     * A name that is safe in a command: the tables go by it to pg_dump and to statements.
     */
    private const string PLAIN_NAME = '~^[a-z][a-z0-9_]*$~D';

    /**
     * @param  array<string, ShapeObject>  $before
     * @param  array<string, ShapeObject>  $after
     * @param  string  $key  the key of the extension
     */
    public function __construct(
        private array $before,
        private array $after,
        private string $key,
    ) {}

    /**
     * A line for each change that is not allowed.
     *
     * @return list<string>
     */
    public function refusals(): array
    {
        $refusals = [];

        foreach ($this->after as $key => $object) {
            $kept = isset($this->before[$key]) && $object->isSame($this->before[$key]);

            if (! $kept && ! $this->isAllowed($object, isset($this->before[$key]))) {
                $refusals[] = $key;
            }
        }

        foreach (array_keys(array_diff_key($this->before, $this->after)) as $key) {
            $refusals[] = __('core.engine.extensions.trial.shape_change.refusals', ['key' => $key]);
        }

        return $refusals;
    }

    /**
     * The names of the tables of the extension after the change.
     *
     * @return list<string>
     */
    public function tables(): array
    {
        return $this->ownNames('table');
    }

    /**
     * The names of the sequences of the extension after the change.
     *
     * @return list<string>
     */
    public function sequences(): array
    {
        return $this->ownNames('sequence');
    }

    /**
     * @param  string  $type
     * @return list<string>
     */
    private function ownNames(string $type): array
    {
        $names = [];

        foreach ($this->after as $object) {
            if ($object->type === $type && $this->isOwn($object->shortName()) && str_starts_with($object->name, 'public.')) {
                $names[] = $object->shortName();
            }
        }

        sort($names);

        return $names;
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private function isOwn(string $name): bool
    {
        return preg_match(self::PLAIN_NAME, $name) === 1 && ExtensionTableName::belongsTo($name, $this->key);
    }

    /**
     * A new or changed object may only be a table, sequence or index of its own, or part of such a table. A table it
     * already had may change too.
     */
    private function isAllowed(ShapeObject $object, bool $existed): bool
    {
        if (! str_starts_with($object->name, 'public.')) {
            return false;
        }

        if ($object->type === 'table' || $object->type === 'sequence') {
            return $this->isOwn($object->shortName());
        }

        // A table may only be a part of another table of the extension, never of one of the journal.
        if ($object->type === 'inheritance') {
            return $this->isOwn($object->table) && $this->isOwn($object->definition);
        }

        if (! $this->isOwn($object->table)) {
            return false;
        }

        if ($object->type === 'foreign key') {
            return $this->isOwn(substr($object->definition, strrpos($object->definition, ' -> ') + 4));
        }

        return match ($object->type) {
            'column', 'constraint' => true,
            'index' => $this->isOwn($object->shortName()),
            default => false,
        };
    }
}
