<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Concerns\ChangesSequenceRunList;
use Domain\Sequences\Contracts\ChatLineSource;
use Domain\Sequences\Contracts\SequenceRunEvent;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;

/**
 * A sequence run ended, finished after its last step or cancelled, in the state it ended in.
 *
 * @deprecated
 */
final readonly class SequenceEnded implements
    ChatLineSource,
    ClientUpdate,
    ListSubjectFact,
    SequenceEvent,
    SequenceRunEvent
{
    use ChangesSequenceRunList;

    public function __construct(
        public string $runId,
        public ActorReference $follower,
        public SequenceRunStatus $status,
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
