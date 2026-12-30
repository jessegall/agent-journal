<?php

declare(strict_types=1);

namespace App\Engine\Attributes;

use Attribute;

/**
 * Marks a property that holds data from outside as it came in, which only its own class reads by key, with the reason.
 * On a class it names a property that has no declaration, such as a column.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class RawData
{
    /**
     * @var list<string>
     */
    public array $properties;

    public function __construct(public string $reason, string ...$properties)
    {
        $this->properties = array_values($properties);
    }
}
