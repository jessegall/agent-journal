<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptAvailable;
use App\States\Data\StackTarget;
use App\Support\Data\RecordIdentity;
use Domain\Sequences\Contracts\ChatLineSource;
use Domain\Sequences\Contracts\SequenceRunEvent;
use Domain\Sequences\Models\SequenceRun;

/**
 * A sequence run started for an agent and session, raised inside the transaction that started it.
 */
final readonly class SequenceStarted implements ChatLineSource, ScriptAvailable, SequenceEvent, SequenceRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public StackTarget $target,
    ) {}

    public function run(): RecordIdentity
    {
        return new RecordIdentity(SequenceRun::linkType(), $this->runId);
    }

    public function follower(): ActorReference
    {
        return $this->target->actorReference();
    }
}
