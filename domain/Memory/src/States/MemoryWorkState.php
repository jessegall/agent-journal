<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Counted;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Events\MemoryUpdated;

/**
 * Counts an agent's tools since it last kept, changed or weighed a memory, and refuses its stop once after enough work.
 */
#[State(AgentActorType::class, 'memory.work', uniqueBy: new Some([]))]
final class MemoryWorkState extends ActorState
{
    /**
     * The tools the agent used since it last kept, changed or weighed a memory.
     */
    #[Counted]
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
     * @return list<StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        $required = $this->settings->numberOf(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED);

        if ($this->wasStopRefused || $this->toolUses < $required) {
            return [];
        }

        $text = __('memory.prompts.keep_before_stop');
        $refusal = StateResponse::refuseStop($text, new Some(MemoryRootState::STOP_TOPIC));

        return [$refusal, new OnDelivery($this->noteRefusedStop(...), new Some($refusal))];
    }

    // ----------[ Events ]----------

    /**
     * Starts the count again once the agent kept a memory.
     *
     * @param  MemoryCreated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoryCreated(MemoryCreated $event): array
    {
        return $this->startCountAgainFor($event->actorId);
    }

    /**
     * Starts the count again once the agent changed a memory.
     *
     * @param  MemoryUpdated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoryUpdated(MemoryUpdated $event): array
    {
        return $this->startCountAgainFor($event->actorId);
    }

    /**
     * Starts the count again once the agent weighed its memories.
     *
     * @param  MemoriesWeighed  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMemoriesWeighed(MemoriesWeighed $event): array
    {
        return $this->startCountAgainFor($event->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * Notes that the stop was refused, so the next one passes.
     *
     * @return list<never>
     */
    private function noteRefusedStop(): array
    {
        $this->wasStopRefused = true;

        return [];
    }

    /**
     * Starts the count again when the actor is the agent.
     *
     * @param  string  $actorId
     * @return list<never>
     */
    private function startCountAgainFor(string $actorId): array
    {
        if ($actorId === $this->actorId) {
            $this->toolUses = 0;
            $this->wasStopRefused = false;
        }

        return [];
    }
}
