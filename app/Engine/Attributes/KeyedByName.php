<?php

declare(strict_types=1);

namespace App\Engine\Attributes;

use Attribute;

/**
 * Marks a property, or what a method gives back, as a map keyed by names from the data, with what the keys are.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
final readonly class KeyedByName
{
    public function __construct(public string $keys) {}
}
