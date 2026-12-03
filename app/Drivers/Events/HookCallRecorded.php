<?php

declare(strict_types=1);

namespace App\Drivers\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A hook call's answer and steps were recorded.
 */
final readonly class HookCallRecorded implements DriverEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $callId,
    ) {}
}
