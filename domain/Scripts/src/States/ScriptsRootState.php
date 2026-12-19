<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\Contracts;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\StateResponse;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Generator;
use Override;
use Throwable;

/**
 * The scripts state every actor starts with: it runs the scripts that wait for events and command requests, and pushes
 * the states that run the scripts of an agent's hook moments and stops.
 */
#[State(Contracts\Actor::class, 'scripts.root', isRoot: true)]
final class ScriptsRootState extends ActorState implements AnyEventReceiver, CommandRequestReceiver
{
    public function __construct(
        private readonly ScriptTriggerRunner $scripts,
        private readonly StateBuilder $states,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receivesEvent(string $event): bool
    {
        return $this->scripts->isWaitedFor($event);
    }

    // ----------[ Lifecycle ]----------

    /**
     * Pushes the states that run the scripts of the actor's hook moments and its stops.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(ScriptHooksState::class, [], $this->actorId);
        yield $this->states->build(ScriptStopState::class, [], $this->actorId);
    }

    // ----------[ Events ]----------

    /**
     * Runs the scripts that wait for the command before it runs; a DENY refuses it, and so does a block that fails, as
     * a guard that breaks must not let the command through.
     *
     * @param  Command  $command
     * @return Generator<mixed, mixed>
     */
    #[Override]
    public function onCommandRequested(Command $command): Generator
    {
        if (! $this->scripts->isWaitedFor($command::class)) {
            return;
        }

        try {
            yield from $this->scripts->evaluate(
                $this->actorId,
                $command::class,
                $command,
                ScriptDeliveryData::inReply(),
            );
        } catch (Throwable $failure) {
            report($failure);

            yield StateResponse::deny(__('scripts.states.scripts_root_state.broken_guard', [
                'reason' => $failure->getMessage(),
            ]));
        }
    }

    /**
     * Runs the scripts that handle the event.
     *
     * @param  BusMessage  $event
     * @return iterable<mixed>
     */
    #[Override]
    public function onEvent(BusMessage $event): iterable
    {
        if (! $this->scripts->isWaitedFor($event::class)) {
            return [];
        }

        $occurrenceKey = $event::class.':'.hash('sha256', serialize($event));

        $delivery = ScriptDeliveryData::forOccurrence($occurrenceKey);

        return $this->scripts->evaluate($this->actorId, $event::class, $event, $delivery);
    }
}
