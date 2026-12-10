<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\ContextLine;
use App\Engine\States\StateAnswer;
use Domain\Actors\Models\Actor;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\MemoryStore;
use Domain\Memory\Models\Memory;

/**
 * The root state of every agent: it shows the agent its heaviest memories when a session starts, and holds the agent
 * once at a stop when it worked a long time without making or weighing a memory.
 */
#[RootState(Actor::class)]
#[StateType('memory.root')]
final class MemoryRootState extends ActorState
{
    public const string INJECTED_LIMIT = 'memory.injected_limit';

    public const string WORK_BEFORE_REQUIRED = 'memory.work_before_required';

    /**
     * The tool uses since the agent last made or weighed a memory.
     */
    public int $toolUses = 0;

    /**
     * Whether the agent was held at a stop since it last made or weighed a memory.
     */
    public bool $wasHeld = false;

    public function __construct(private readonly MemoryStore $memories, private readonly Settings $settings) {}

    // ----------[ Hooks ]----------

    /**
     * Shows the agent its heaviest active memories, at most the injected limit.
     *
     * @return iterable<ContextLine>
     */
    public function onSessionStarted(HookCall $call): iterable
    {
        $limit = $this->settings->numberOf(self::INJECTED_LIMIT);

        foreach ($this->memories->heaviestOf(new KeyedActor($this->actorId), $limit) as $memory) {
            yield new ContextLine($this->lineOf($memory));
        }
    }

    /**
     * Counts the tool use.
     *
     * @return iterable<never>
     */
    public function onToolFinished(HookCall $call): iterable
    {
        $this->toolUses++;

        return [];
    }

    /**
     * Holds the agent once when it worked long without making or weighing a memory.
     *
     * @return iterable<StateAnswer>
     */
    public function onStopRequested(HookCall $call): iterable
    {
        if ($this->mustBeHeld()) {
            $this->wasHeld = true;

            yield StateAnswer::deny('Make a memory of what you must still know, or weigh the ones you have, before you stop.');
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the count again when the agent made a memory.
     *
     * @return iterable<never>
     */
    public function onMemoryCreated(MemoryCreated $event): iterable
    {
        return $this->startCountAgainFor($event->actorId);
    }

    /**
     * Starts the count again when the agent weighed memories.
     *
     * @return iterable<never>
     */
    public function onMemoriesWeighed(MemoriesWeighed $event): iterable
    {
        return $this->startCountAgainFor($event->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the stop is the first one after enough work with no memory made or weighed.
     */
    private function mustBeHeld(): bool
    {
        $required = $this->settings->numberOf(self::WORK_BEFORE_REQUIRED);

        return ! $this->wasHeld && $this->toolUses >= $required;
    }

    /**
     * Forgets the tool uses and the hold when the event is about this state's agent.
     *
     * @return iterable<never>
     */
    private function startCountAgainFor(string $actorId): iterable
    {
        if ($actorId === $this->actorId) {
            $this->toolUses = 0;
            $this->wasHeld = false;
        }

        return [];
    }

    /**
     * The context line that shows a memory by its number and weight.
     */
    private function lineOf(Memory $memory): string
    {
        return "Memory {$memory->number} (weight {$memory->weight}): {$memory->text}";
    }
}
