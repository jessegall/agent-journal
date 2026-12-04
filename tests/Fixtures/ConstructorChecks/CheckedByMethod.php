<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorChecks;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class CheckedByMethod extends Data
{
    public function __construct(public readonly int $count)
    {
        $this->assertPositive();
    }

    private function assertPositive(): void
    {
        if ($this->count < 0) {
            throw new InvalidArgumentException('negative');
        }
    }
}
