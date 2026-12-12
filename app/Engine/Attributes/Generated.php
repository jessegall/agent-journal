<?php

declare(strict_types=1);

namespace App\Engine\Attributes;

use Attribute;

/**
 * Marks a class a code generator wrote, by the generator's key, so regenerating deletes it first.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Generated
{
    public function __construct(public string $key) {}
}
