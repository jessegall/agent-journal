<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Attributes;

use Attribute;

/**
 * The word a placeholder stands for, as it is written between the braces.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlaceholderKey
{
    public function __construct(public string $key) {}
}
