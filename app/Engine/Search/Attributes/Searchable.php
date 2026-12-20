<?php

declare(strict_types=1);

namespace App\Engine\Search\Attributes;

use Attribute;

/**
 * Says which attributes of a record are searched, the one that names the record first. One of a relation is written with the
 * relation before it, such as messages.body, and is searched inside the record.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Searchable
{
    /**
     * @var non-empty-list<string>
     */
    public array $attributes;

    public function __construct(string $name, string ...$others)
    {
        $this->attributes = [$name, ...array_values($others)];
    }
}
