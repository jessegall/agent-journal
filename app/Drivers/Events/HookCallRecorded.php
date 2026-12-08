<?php

declare(strict_types=1);

namespace App\Drivers\Events;

/**
 * A hook call's answer and steps were recorded.
 */
final readonly class HookCallRecorded implements DriverEvent
{
    public function __construct(
        public string $callId,
    ) {}
}
