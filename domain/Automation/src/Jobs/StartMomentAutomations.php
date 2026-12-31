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
        foreach ($automations->agentKeysFor($this->event) as $key) {
            foreach ($triggers->find($key) as $trigger) {
                if (! $trigger instanceof ActorTrigger) {
                    continue;
                }

                foreach ($this->factsOf($trigger) as $facts) {
                    $isMet = static fn (TriggerConditionData $condition): bool => $trigger->matches($facts, $condition);

                    foreach ($moments->commandsFor($facts->actorId, $key, $this->occurrence, $isMet) as $command) {
                        try {
                            $commands->dispatch($command);
                        } catch (ModelNotFoundException) {
                            // The rule was deleted after it was selected.
                        }
                    }
                }
            }
        }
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
