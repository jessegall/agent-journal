<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY)]
final readonly class Deferred
{
    public function __construct(public string $group) {}
}
