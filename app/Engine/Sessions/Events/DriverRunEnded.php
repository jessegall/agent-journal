<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A driver run's turn ended: its token no longer works, and its hook calls stay.
 */
final readonly class DriverRunEnded implements BusMessage
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
