<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\TurnDispatchEvent;

/**
 * A turn's dispatch waits, such as while its session's live turn goes on, and is taken again when due.
 */
final readonly class TurnDispatchPostponed implements SessionEvent, TurnDispatchEvent
{
    use DefersUntilCommit;

    public function __construct(public string $requestId) {}
}
