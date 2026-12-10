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
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

/**
 * @deprecated
 */
#[StateType('sequences.root', schemaVersion: 1)]
final class SequenceRootState extends SessionRootState
{
    public function __construct(
        SessionStart $start,
        private readonly StateBuilder $states,
    ) {
        parent::__construct($start);
    }

    /**
     * @param  SequenceRunResolver<SequenceRun>  $followed
     */
    public function onSequenceWorkAccepted(
        SequenceWorkAccepted $event,
        SequenceRunResolver $followed,
    ): WorkPush {
        $run = $followed->ownedBy($event->target->actorReference())->byId($event->runId)->resolve();
        $work = $this->states->makeAs(FollowSequenceState::class, new SequenceRunStart($run));

        return new WorkPush($work, PushMode::Activate);
    }
}
