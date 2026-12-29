<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use App\Engine\Data\JournalDto;

/**
 * What the databases of a copy hold besides their rows, and which migrations ran.
 */
final class CopySnapshot extends JournalDto
{
    /**
     * @param  array<string, ShapeObject>  $objects  each object by its key
     * @param  list<string>  $migrations
     */
    public function __construct(
        public readonly array $objects,
        public readonly array $migrations,
    ) {}

    /**
     * The snapshot as one line of text.
     */
    public function encode(): string
    {
        $objects = array_map(
            static fn (ShapeObject $object): array => [
                $object->type,
                $object->name,
                $object->table,
                $object->definition,
            ],
            array_values($this->objects),
        );

        return json_encode([
            'objects' => $objects,
            'migrations' => $this->migrations,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * The snapshot of such a line.
     */
    public static function decode(string $line): self
    {
        $read = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $objects = [];

        foreach ($read['objects'] as [$type, $name, $table, $definition]) {
            $object = new ShapeObject($type, $name, $table, $definition);

            $objects[$object->key()] = $object;
        }

        return new self($objects, array_values($read['migrations']));
    }
}
