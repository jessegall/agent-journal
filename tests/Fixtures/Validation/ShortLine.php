<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class ShortLine extends Data
{
    public function __construct(#[Max(3)] public readonly string $text) {}
}
