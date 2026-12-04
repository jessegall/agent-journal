<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorChecks;

use InvalidArgumentException;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class CheckedByAttribute extends Data
{
    public function __construct(#[Min(0)] public readonly int $count) {}

    public function assertBelow(int $limit): void
    {
        if ($this->count >= $limit) {
            throw new InvalidArgumentException('too many');
        }
    }
}
