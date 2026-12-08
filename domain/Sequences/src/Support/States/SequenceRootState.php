<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\States;

use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Decisions\WorkPush;
use App\States\Enums\PushMode;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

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
        #[Bind('runId'), Scoped(SequenceRunResolver::OWNED_BY, 'target.actorReference')]
        SequenceRunResolver $followed,
    ): WorkPush {
        $run = $followed->resolve();
        $work = $this->states->makeAs(FollowSequenceState::class, new SequenceRunStart($run));

        return new WorkPush($work, PushMode::Activate);
    }
}
