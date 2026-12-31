<?php

declare(strict_types=1);

namespace Domain\Integrations\States;

use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Integrations\Events\ChangeOutcomeUnwritten;
use Generator;

/**
 * Notifies an agent of what came of a change it prepared where its user does not see it.
 */
#[State(AgentActorType::class, 'integrations.root', isRoot: true)]
final class IntegrationsRootState extends ActorState
{
    /**
     * Gives the agent the outcome, and starts it when it does nothing.
     *
     * @param  ChangeOutcomeUnwritten  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onChangeOutcomeUnwritten(ChangeOutcomeUnwritten $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new WakeLine($event->source, $event->line, writerId: new Some($event->writerId));
        }
    }
}
