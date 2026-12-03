<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportHelpers\Support\Clock;

use Tests\Fixtures\SupportHelpers\Support\Clock\Contracts\Clock;

final readonly class SystemClock implements Clock
{
    public function now(): int
    {
        return time();
    }
}
