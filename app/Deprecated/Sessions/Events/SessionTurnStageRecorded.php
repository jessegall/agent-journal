<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Enums\TurnStage;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn reached a stage its driver reports, such as the driver being ready or the answer being delivered.
 *
 * @deprecated
 */
final readonly class SessionTurnStageRecorded implements SessionEvent, SessionFact, SessionTurnEvent
{
    public function __construct(
        public string $turnId,
        public string $sessionId,
        public TurnStage $stage,
    ) {}
}
