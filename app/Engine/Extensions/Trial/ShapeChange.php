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
        return array_keys($this->refused());
    }

    /**
     * Each object whose change is not allowed, by the line that says so.
     *
     * @return array<string, ShapeObject>
     */
    public function refused(): array
    {
        $refused = [];

        foreach ($this->after as $key => $object) {
            $kept = isset($this->before[$key]) && $object->isSame($this->before[$key]);

            if (! $kept && ! $this->isAllowed($object)) {
                $refused[$key] = $object;
            }
        }

        // What goes, or changes its name, has to be its own by the same test as what comes.
        foreach (array_diff_key($this->before, $this->after) as $key => $object) {
            if (! $this->isAllowed($object)) {
                $refused[__('core.engine.extensions.trial.shape_change.refusals', ['key' => $key])] = $object;
            }
        }

        return $refused;
    }

    /**
     * The names of its tables and sequences that were there before the change and are not after it.
     *
     * @return list<string>
     */
    public function gone(): array
    {
        $gone = [];

        foreach (['table', 'sequence'] as $type) {
            $before = $this->ownNames($type, $this->before);

            array_push($gone, ...array_diff($before, $this->ownNames($type, $this->after)));
        }

        return $gone;
    }

    /**
     * The names of the tables of the extension after the change.
     *
     * @return list<string>
     */
    public function tables(): array
    {
        return $this->ownNames('table', $this->after);
    }

    /**
     * The names of the sequences of the extension after the change.
     *
     * @return list<string>
     */
    public function sequences(): array
    {
        return $this->ownNames('sequence', $this->after);
    }

    /**
     * @param  string  $type
     * @param  array<string, ShapeObject>  $objects
     * @return list<string>
     */
    private function ownNames(string $type, array $objects): array
    {
        $names = [];

        foreach ($objects as $object) {
            if ($object->type === $type && $this->isOwnInPublic($object)) {
                $names[] = $object->shortName();
            }
        }

        sort($names);

        return $names;
    }

    /**
     * Whether the name is a plain name of the extension's own.
     */
    private function isOwn(string $name): bool
    {
        return ExtensionTableName::isPlainNameOf($name, $this->key);
    }

    /**
     * Whether the object is one of the extension's own in the public schema.
     */
    private function isOwnInPublic(ShapeObject $object): bool
    {
        return $this->isOwn($object->shortName()) && str_starts_with($object->name, 'public.');
    }

    /**
     * A new or changed object may only be a table, sequence or index of its own, or part of such a table.
     */
    private function isAllowed(ShapeObject $object): bool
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
