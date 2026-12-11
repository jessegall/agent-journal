<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorChecks;

use InvalidArgumentException;

final class CheckedService
{
    public function __construct(int $count)
    {
        if ($count < 0) {
            throw new InvalidArgumentException('negative');
        }
    }

    public static function assertPositive(int $count): void
    {
        if ($count < 0) {
            throw new InvalidArgumentException('negative');
        }
    }
}
