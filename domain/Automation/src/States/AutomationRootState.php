<?php

declare(strict_types=1);

namespace Domain\Automation\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\HeldLine;
use Domain\Automation\Events\DraftGiven;
use Domain\Core\Agents\AgentActorType;
use Generator;

/**
 * Gives an agent the automation drafts of its user that were left to it.
 */
#[State(AgentActorType::class, 'automation.root', isRoot: true)]
final class AutomationRootState extends ActorState
{
    /**
     * Holds the line about the draft until the next step of the agent.
     *
     * @param  DraftGiven  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('actorId')]
    public function onDraftGiven(DraftGiven $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new HeldLine($event->source, $event->line);
        }
    }
}
