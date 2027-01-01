<?php

declare(strict_types=1);

namespace Domain\Integrations\States;

use App\Engine\Bus\Command;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\StateResponse;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Domain\Integrations\Events\OutcomeUnwritten;
use Domain\Integrations\Support\AgentServiceLimitReader;
use Generator;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Notifies an agent of a decision that could not be written in its chat, and keeps one with a list of services to
 * starting child agents alone.
 */
#[State(AgentActorType::class, 'integrations.root', isRoot: true)]
final class IntegrationsRootState extends ActorState implements CommandRequestReceiver
{
    /**
     * The reader of the lists is made only for a start, as every hook makes this state.
     */
    public function __construct(private readonly Container $container) {}

    /**
     * Refuses an agent with a list every start outside dispatch, as the list would not go with it.
     *
     * @param  Command  $command
     * @return Generator<mixed, StateResponse>
     */
    #[Override]
    public function onCommandRequested(Command $command): Generator
    {
        if (! $command instanceof StartsOutsideDispatch || ! $command->startsOutsideDispatch()) {
            return;
        }

        $limits = $this->container->make(AgentServiceLimitReader::class);

        $limits->forget();

        if ($limits->limitOf($this->actorId)->listedIds()->isDefined()) {
            yield StateResponse::deny(__('integrations.prompts.start_refused.listed'));
        }
    }

    /**
     * Gives the agent the outcome, and starts it when it does nothing.
     *
     * @param  OutcomeUnwritten  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onOutcomeUnwritten(OutcomeUnwritten $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new WakeLine($event->source, $event->line, writerId: new Some($event->writerId));
        }
    }
}
