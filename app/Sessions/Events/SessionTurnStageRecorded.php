<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionFact;
use App\Sessions\Contracts\SessionTurnEvent;
use App\Sessions\Enums\TurnStage;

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
