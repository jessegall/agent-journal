<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A check's run gave no result: its assessment found problems. Raised once per assessment after it is stored, for the
 * run's actor and the project owner, with every problem code.
 *
 * @deprecated
 */
final readonly class EvidenceFoundInvalid implements ProcessEvent
{
    public ActorReference $actor;

    /**
     * @param  list<string>  $codes
     */
    public function __construct(
        public string $resultId,
        public string $segmentRunId,
        ActorIdentity $actor,
        public array $codes,
    ) {
        $this->actor = ActorReference::of($actor);
    }
}
