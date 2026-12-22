<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Generator;
use Override;

/**
 * An agent waiting for a background process it started: it may end its turn until the process ends, and is notified of
 * that end as of the end of any process it started.
 */
#[State(Actor::class, 'agents.waiting', uniqueBy: new Some(['processId']))]
final class WaitingState extends ActorState
{
    /**
     * The id of the process the agent waits for.
     */
    public string $processId;

    /**
     * The name the agent gave the process.
     */
    public string $title;

    /**
     * The inbox the agent worked in when it began to wait; none outside one.
     *
     * @var Option<string>
     */
    public Option $inboxId;

    /**
     * Whether the process ended.
     */
    public bool $isDone = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    /**
     * Whether the process the agent waits for in this inbox still runs.
     */
    public function isWaitingIn(string $inboxId): bool
    {
        return ! $this->isDone && $this->inboxId->select($inboxId)->isDefined();
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return Generator<mixed, AgentWaitEnded>
     */
    #[Override]
    public function onExit(): Generator
    {
        yield new AgentWaitEnded($this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Lets the agent end its turn while the process runs.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield StateResponse::allow();
    }

    // ----------[ Events ]----------

    /**
     * Ends the wait when the process ends.
     *
     * @param  BackgroundProcessEnded  $event
     * @return list<never>
     */
    public function onBackgroundProcessEnded(BackgroundProcessEnded $event): array
    {
        if ($event->processId === $this->processId) {
            $this->isDone = true;
        }

        return [];
    }
}
