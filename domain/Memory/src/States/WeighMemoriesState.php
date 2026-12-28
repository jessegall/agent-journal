<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Models\Memory;
use Override;

/**
 * Holds an agent's stop until it weighed every memory it holds, once its context passed a mark; a compaction lets it go.
 */
#[State(AgentActorType::class, 'memory.weigh', uniqueBy: new Some([]))]
final class WeighMemoriesState extends ActorState
{
    /**
     * The memories the agent weighed since the mark.
     *
     * @var list<string>
     */
    public array $weighedIds = [];

    /**
     * Whether every memory was weighed, or a compaction ended the weighing.
     */
    public bool $isDone = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->weighedIds = [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Hooks ]----------

    /**
     * Lets go of the weighing when the context was compacted.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($call->isAfterCompaction()) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Refuses the agent's stop until it weighed every memory, except right after a refused stop.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        if ($call->isAfterRefusedStop()) {
            return [];
        }

        $text = __('memory.prompts.weigh_before_stop');

        return [StateResponse::refuseStop($text, new Some(MemoryRootState::STOP_TOPIC))];
    }

    // ----------[ Events ]----------

    /**
     * Keeps the memories the agent weighed, and ends the weighing once none of its active memories is left.
     *
     * @param  MemoriesWeighed  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoriesWeighed(MemoriesWeighed $event): array
    {
        if ($event->actorId === $this->actorId) {
            $weighed = array_unique([...$this->weighedIds, ...$event->memoryIds]);

            $this->weighedIds = array_values($weighed);
            $this->isDone = $this->hasNothingToWeigh();
        }

        return [];
    }

    /**
     * Ends the weighing when the last memory that still had to be weighed is deleted.
     *
     * @param  MemoryDeleted  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoryDeleted(MemoryDeleted $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->isDone = $this->hasNothingToWeigh();
        }

        return [];
    }

    /**
     * Checks again whether anything is left to weigh once the agent saved a memory.
     *
     * @param  MemoryCreated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoryCreated(MemoryCreated $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->isDone = $this->hasNothingToWeigh();
        }

        return [];
    }

    /**
     * Checks again whether anything is left to weigh once the agent changed a memory, such as making it permanent.
     *
     * @param  MemoryUpdated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoryUpdated(MemoryUpdated $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->isDone = $this->hasNothingToWeigh();
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether no active memory of the agent is left that it did not weigh.
     */
    private function hasNothingToWeigh(): bool
    {
        return Memory::query()->forActor($this->actorId)->active()->outsideIds($this->weighedIds)->doesntExist();
    }
}
