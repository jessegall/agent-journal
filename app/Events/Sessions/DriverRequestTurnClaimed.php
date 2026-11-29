<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Agents\Drivers\Contracts\DriverRequestEvent;

/**
 * A host claimed a turn request up to the watermark given.
 */
final readonly class DriverRequestTurnClaimed implements DriverRequestEvent, SessionEvent
{
    public function __construct(
        public string $requestId,
        public int $requested,
    ) {}
}
