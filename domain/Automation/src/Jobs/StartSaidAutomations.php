<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Bus\EventSourceRegistry;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\SpokenWords;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Runs every automation that waits for the words of an event, in the record it happened in.
 */
final readonly class StartSaidAutomations implements RecoverableJob, ShouldQueue
{
    /**
     * How many words of a long text one query looks for.
     */
    private const int WORDS_AT_ONCE = 1000;

    /**
     * The rules at once.
     */
    private const int RULES_AT_ONCE = 100;

    public function __construct(public BusMessage $event) {}

    /**
     * Finds the automations by the words of the text. One that cannot start holds up none of the others.
     */
    public function handle(EventSourceRegistry $sources, CommandBus $commands): void
    {
        foreach ($sources->routesOf($this->event) as $route) {
            $body = SpokenWords::of($route->text);

            foreach (array_chunk($body->distinct(), self::WORDS_AT_ONCE) as $words) {
                self::startThoseWaitingFor($words, $route, $body, $commands);
            }
        }
    }

    /**
     * Runs the automations that wait for one of the words, as far as the text holds all they wait for.
     *
     * @param  list<string>  $words
     * @param  EventRouteData  $route
     * @param  SpokenWords  $body
     * @param  CommandBus  $commands
     */
    private static function startThoseWaitingFor(
        array $words,
        EventRouteData $route,
        SpokenWords $body,
        CommandBus $commands,
    ): void {
        $waiting = Automation::query()->waitingForWords($route->place, $words, $route->actorId);

        foreach ($waiting->lazyById(self::RULES_AT_ONCE) as $automation) {
            if ($automation->hears($route, $body)) {
                $occurrence = OccurrenceData::ofEvent($route, $automation->version);

                try {
                    $commands->dispatch(new RunAutomationCommand($automation->id, $occurrence));
                } catch (ModelNotFoundException) {
                    // The rule was deleted after it was selected.
                }
            }
        }
    }
}
