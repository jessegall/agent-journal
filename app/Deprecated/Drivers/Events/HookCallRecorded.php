<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Events;

use App\Deprecated\Drivers\Events\DriverEvent;
/**
 * A hook call's answer and steps were recorded.
 *
 * @deprecated
 */
final readonly class HookCallRecorded implements DriverEvent
{
    public function __construct(
        public string $callId,
    ) {}
}
