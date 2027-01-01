<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\Events\WordsShown;
use App\Engine\Triggers\TriggerRegistry;
use Closure;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Automation\Support\MomentAutomations;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Matches what happened to agents to the automations of their chats that wait for it.
 */
final readonly class StartMomentAutomations implements RecoverableJob, ShouldQueue
{
    /**
     * The one key of what happened, the same however often the job runs.
     */
    public string $occurrence;

    public function __construct(public BusMessage $event)
    {
        $this->occurrence = 'moment:'.Str::ulid();
    }

    /**
     * Starts the automations whose condition is met, once for each agent.
     */
    public function handle(
        AutomationTriggers $automations,
        TriggerRegistry $triggers,
        MomentAutomations $moments,
        CommandBus $commands,
    ): void {
        foreach ($this->waitingByActor($automations, $triggers) as $actorId => $waitingByKey) {
            $isMetByKey = array_map($this->conditionOf(...), $waitingByKey);

            foreach ($moments->commandsFor($actorId, $isMetByKey, $this->occurrence) as $command) {
                try {
                    $commands->dispatch($command);
                } catch (ModelNotFoundException) {
                    // The rule was deleted after it was selected.
                }
            }
        }
    }

    /**
     * What happened to each actor, with the trigger that reads it, by the key it waits under.
     *
     * @param  AutomationTriggers  $automations
     * @param  TriggerRegistry  $triggers
     * @return array<string, array<string, list<array{ActorTrigger, TriggerFacts}>>>
     */
    private function waitingByActor(AutomationTriggers $automations, TriggerRegistry $triggers): array
    {
        $waiting = [];

        foreach ($automations->agentKeysFor($this->event) as $key) {
            foreach ($triggers->find($key) as $trigger) {
                if (! $trigger instanceof ActorTrigger) {
                    continue;
                }

                foreach ($this->factsOf($trigger) as $facts) {
                    $waiting[$facts->actorId][$key][] = [$trigger, $facts];
                }
            }
        }

        return $waiting;
    }

    /**
     * Whether a condition is met by one of the facts read of the event.
     *
     * @param  list<array{ActorTrigger, TriggerFacts}>  $happened
     * @return Closure(TriggerConditionData): bool
     */
    private function conditionOf(array $happened): Closure
    {
        return static fn (TriggerConditionData $condition): bool => array_any(
            $happened,
            static fn (array $one): bool => $one[0]->matches($one[1], $condition),
        );
    }

    /**
     * What happened, and to whom.
     *
     * @param  ActorTrigger  $trigger
     * @return iterable<TriggerFacts>
     */
    private function factsOf(ActorTrigger $trigger): iterable
    {
        if ($this->event instanceof WordsShown) {
            return $this->event->shown;
        }

        if ($trigger instanceof ActorSource) {
            return $trigger->factsFor($this->event);
        }

        return [];
    }
}
