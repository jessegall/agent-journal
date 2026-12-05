<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\States;

use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Decisions\WorkPush;
use App\States\Enums\PushMode;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

#[StateType('sequences.root', schemaVersion: 1)]
final class SequenceRootState extends SessionRootState
{
    public function __construct(
        SessionStart $start,
        private readonly StateBuilder $states,
        private readonly SequenceRunReader $runs,
    ) {
        parent::__construct($start);
    }

    public function onSequenceWorkAccepted(SequenceWorkAccepted $event): WorkPush
    {
        $run = $this->runs->followedBy($this->target, $event->runId);
        $work = $this->states->makeAs(FollowSequenceState::class, new SequenceRunStart($run));

        return new WorkPush($work, PushMode::Activate);
    }
}
