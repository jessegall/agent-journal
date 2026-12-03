<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Support\Clock\Contracts;

/**
 * A helper's swap point: tests give the clock a fake.
 */
interface Clock
{
    public function now(): int;
}
