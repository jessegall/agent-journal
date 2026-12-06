<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptAvailable;
use App\Support\Data\RecordIdentity;
use Domain\Sequences\Contracts\ChatLineSource;
use Domain\Sequences\Contracts\SequenceStepEvent;
use Domain\Sequences\Models\SequenceRun;

/**
 * A sequence run came to a step, numbered from one, which its agent now follows.
 */
final readonly class SequenceStepReached implements ChatLineSource, ScriptAvailable, SequenceEvent, SequenceStepEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public ActorReference $follower,
        public int $step,
    ) {}

    public function run(): RecordIdentity
    {
        return SequenceRun::identityOf($this->runId);
    }

    public function follower(): ActorReference
    {
        return $this->follower;
    }
}
