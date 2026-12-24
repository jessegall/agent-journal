<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\Contracts\ActorOriginReader;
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

    private const int RULES_AT_ONCE = 100;

    public function __construct(public BusMessage $event) {}

    /**
     * Finds the automations by the words of the text. One that cannot start holds up none of the others. The words of
     * someone of another journal start only those that name them.
     */
    public function handle(EventSourceRegistry $sources, CommandBus $commands, ActorOriginReader $origins): void
    {
        foreach ($sources->routesOf($this->event) as $route) {
            $body = SpokenWords::of($route->text);
            $isOutsider = $origins->originsOf([$route->actorId]) !== [];

            foreach (array_chunk($body->distinct(), self::WORDS_AT_ONCE) as $words) {
                self::startThoseWaitingFor($words, $route, $body, $isOutsider, $commands);
            }
        }
    }

    /**
     * Runs the automations that wait for one of the words, as far as the text holds all they wait for.
     *
     * @param  list<string>  $words
     * @param  EventRouteData  $route
     * @param  SpokenWords  $body
     * @param  bool  $isOutsider
     * @param  CommandBus  $commands
     */
    private static function startThoseWaitingFor(
        array $words,
        EventRouteData $route,
        SpokenWords $body,
        bool $isOutsider,
        CommandBus $commands,
    ): void {
        $waiting = Automation::query()->waitingForWords($route->place, $words, $route->actorId);

        if ($isOutsider) {
            $waiting->waitingForSpeaker($route->actorId);
        }

        foreach ($waiting->lazyById(self::RULES_AT_ONCE) as $automation) {
            if ($automation->hears($route, $body)) {
                self::start($automation, $route, $commands);
            }
        }
    }

    /**
     * Runs the automation for the words; nothing happens for one deleted after it was selected.
     */
    private static function start(Automation $automation, EventRouteData $route, CommandBus $commands): void
    {
        $occurrence = OccurrenceData::ofEvent($route, $automation->version);

        try {
            $commands->dispatch(new RunAutomationCommand($automation->id, $occurrence));
        } catch (ModelNotFoundException) {
            // There is nothing left to run.
        }
    }
}
