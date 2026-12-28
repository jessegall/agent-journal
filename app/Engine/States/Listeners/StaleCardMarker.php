<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Contracts\OneActorChange;
use App\Engine\States\StateTypeRegistry;

/**
 * Marks the cards of all actors as stale after an event a state named for it.
 */
final readonly class StaleCardMarker
{
    public function __construct(
        private StateTypeRegistry $types,
        private CommandBus $commands,
    ) {}

    /**
     * Marks them when the event is one of those: the card of the actor it names, else every card.
     */
    public function handle(BusMessage $event): void
    {
        if (! $this->types->makesCardsStale($event::class)) {
            return;
        }

        $actorId = $event instanceof OneActorChange ? new Some($event->actorId) : new None();

        $this->commands->dispatch(new MarkToolCardsStaleCommand($actorId));
    }
}
