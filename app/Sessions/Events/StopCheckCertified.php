<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\StopCheckEvent;

/**
 * A stop attempt was certified.
 */
final readonly class StopCheckCertified implements SessionEvent, StopCheckEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $attemptId,
    ) {}
}
