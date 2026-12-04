<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorChecks;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class CheckedInConstructor extends Data
{
    public function __construct(public readonly int $count)
    {
        if ($count < 0) {
            throw new InvalidArgumentException('negative');
        }
    }
}
