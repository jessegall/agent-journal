<?php

declare(strict_types=1);

namespace Domain\Sequences\Support\States;

use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;
use Generator;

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

    /**
     * @return Generator<int, AgentState>
     */
    public function onSequenceStarted(SequenceStarted $event): Generator
    {
        if ($event->target->isSameAs($this->target)) {
            $run = $this->runs->followedBy($this->target, $event->runId);

            yield $this->states->make(new SequenceRunStart($run));
        }
    }
}
