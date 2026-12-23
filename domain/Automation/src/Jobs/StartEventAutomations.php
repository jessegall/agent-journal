<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Bus\EventSourceRegistry;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\TriggerRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Matches event routes to the rules waiting for them. */
final readonly class StartEventAutomations implements RecoverableJob, ShouldQueue
{
    public function __construct(public BusMessage $event) {}

    /** Admits matching rules through the same command that handles time and words. */
    public function handle(TriggerRegistry $triggers, EventSourceRegistry $sources, CommandBus $commands): void
    {
        $routes = $sources->routesOf($this->event);

        foreach ($triggers->keysFor($this->event) as $key) {
            foreach ($triggers->find($key) as $trigger) {
                foreach ($routes as $route) {
                    self::startWaiting($route, $key, $trigger, $commands);
                }
            }
        }
    }

    /** Runs the matching rules in one place. */
    private static function startWaiting(EventRouteData $route, string $key, Trigger $trigger, CommandBus $bus): void
    {
        $waiting = Automation::query()->waitingForEvent($route->place, $key)
            ->where('created_at', '<=', $route->happenedAt);

        foreach ($waiting->lazyById(100) as $automation) {
            $occurrence = OccurrenceData::ofEvent($route, $automation->version, RunCause::Event);

            foreach ($automation->trigger->event() as $condition) {
                if (! $trigger->matches($occurrence, $condition)) {
                    continue;
                }

                try {
                    $bus->dispatch(new RunAutomationCommand($automation->id, $occurrence));
                } catch (ModelNotFoundException) {
                    // The rule was deleted after it was selected.
                }
            }
        }
    }
}
