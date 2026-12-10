<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Concerns\ChangesSequenceRunList;
use Domain\Sequences\Contracts\ChatLineSource;
use Domain\Sequences\Contracts\SequenceStepEvent;
use Domain\Sequences\Models\SequenceRun;

/**
 * A step of a sequence run ended, numbered from one, as its agent went on past it.
 *
 * @deprecated
 */
final readonly class SequenceStepEnded implements
    ChatLineSource,
    ClientUpdate,
    ListSubjectFact,
    SequenceEvent,
    SequenceStepEvent
{
    use ChangesSequenceRunList;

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
