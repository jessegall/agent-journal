<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;

/**
 * Counts an agent's tools since it last kept or weighed a memory, and refuses its stop once after enough work.
 */
#[State(AgentRecipient::class, 'memory.work', uniqueBy: new Some([]))]
final class MemoryWorkState extends ActorState
{
    /**
     * The tools the agent used since it last kept or weighed a memory.
     */
    public int $toolUses = 0;

    /**
     * Whether the agent's stop was refused once already for this work.
     */
    public bool $wasStopRefused = false;

    public function __construct(private readonly Settings $settings) {}

    // ----------[ Hooks ]----------

    /**
     * Counts the tool the agent used.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        $this->toolUses++;

        return [];
    }

    /**
     * Refuses the agent's stop once after enough work without a memory.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        $required = $this->settings->numberOf(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED);

        if ($this->wasStopRefused || $this->toolUses < $required) {
            return [];
        }

        $this->wasStopRefused = true;

        return [
            StateResponse::refuseStop(__('memory.states.work.hold_until_kept')),
        ];
    }

    // ----------[ Events ]----------

    /**
     * Starts the count again once the agent kept a memory.
     *
     * @param  MemoryCreated  $event
     * @return list<never>
     */
    public function onMemoryCreated(MemoryCreated $event): array
    {
        $this->startCountAgainFor($event->actorId);

        return [];
    }

    /**
     * Starts the count again once the agent weighed its memories.
     *
     * @param  MemoriesWeighed  $event
     * @return list<never>
     */
    public function onMemoriesWeighed(MemoriesWeighed $event): array
    {
        $this->startCountAgainFor($event->actorId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Starts the count again when the actor is the agent.
     */
    private function startCountAgainFor(string $actorId): void
    {
        if ($actorId === $this->actorId) {
            $this->toolUses = 0;
            $this->wasStopRefused = false;
        }
    }
}
