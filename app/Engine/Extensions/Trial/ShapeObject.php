<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Str;

/**
 * One object of a database: a table, a column, a trigger and the like.
 */
final class ShapeObject extends JournalDto
{
    /**
     * @param  string  $type
     * @param  string  $name  with its schema and table, where it has them
     * @param  string  $table  the table it belongs to; empty for one that belongs to none
     * @param  string  $definition
     */
    public function __construct(
        public readonly string $type,
        public readonly string $name,
        public readonly string $table,
        public readonly string $definition,
    ) {}

    /**
     * @return string
     */
    public function key(): string
    {
        return "{$this->type} {$this->name}";
    }

    /**
     * The same object, named with the database it is in.
     */
    public function within(string $database): self
    {
        return new self($this->type, "{$database}:{$this->name}", $this->table, $this->definition);
    }

    /**
     * The name without its schema.
     */
    public function shortName(): string
    {
        return Str::after($this->name, '.');
    }

    /**
     * @param  self  $other
     * @return bool
     */
    public function isSame(self $other): bool
    {
        return $this->definition === $other->definition;
    }
}
