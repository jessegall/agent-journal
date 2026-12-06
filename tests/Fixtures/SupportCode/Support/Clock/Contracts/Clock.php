<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportCode\Support\Clock\Contracts;

/**
 * The clock's swap point: tests give the clock a fake.
 */
interface Clock
{
    public function now(): int;
}
