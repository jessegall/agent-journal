<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Concerns\ChangesSequenceRunList;
use Domain\Sequences\Contracts\ChatLineSource;
use Domain\Sequences\Contracts\SequenceRunEvent;
use Domain\Sequences\Models\SequenceRun;

/**
 * A sequence run started for an agent and session, raised inside the transaction that started it.
 *
 * @deprecated
 */
final readonly class SequenceStarted implements
    ChatLineSource,
    ClientUpdate,
    ListSubjectFact,
    SequenceEvent,
    SequenceRunEvent
{
    use ChangesSequenceRunList;

    public function __construct(
        public string $runId,
        public StackTarget $target,
    ) {}

    public function run(): RecordIdentity
    {
        return SequenceRun::identityOf($this->runId);
    }

    public function follower(): ActorReference
    {
        return $this->target->actorReference();
    }
}
