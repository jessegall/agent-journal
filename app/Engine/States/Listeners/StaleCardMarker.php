<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\SelectiveListener;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Contracts\OneActorChange;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\StateTypeRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Marks the cards of all actors as stale after an event a state named for it, and has them written anew at once, so no
 * tool finds a stale one.
 */
#[Scoped]
final readonly class StaleCardMarker implements SelectiveListener
{
    public function __construct(
        private StateTypeRegistry $types,
        private CommandBus $commands,
        private Dispatcher $jobs,
    ) {}

    /**
     * Marks them when the event is one of those: the card of the actor it names, else every card.
     */
    public function handle(BusMessage $event): void
    {
        if (! $this->actsOn($event::class)) {
            return;
        }

        $actorId = $this->actorId($event);

        $marked = $this->commands->dispatch(new MarkToolCardsStaleCommand($actorId));

        if ($actorId->isEmpty()) {
            $this->jobs->dispatch(new RenewStaleCards());

            return;
        }

        if ($marked > 0) {
            $this->commands->dispatch(new RenewToolCardCommand($actorId->get()));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actsOn(string $event): bool
    {
        return $this->types->makesCardsStale($event);
    }

    /**
     * The one actor the change is about, when it is about one.
     *
     * @param  BusMessage  $event
     * @return Option<string>
     */
    private function actorId(BusMessage $event): Option
    {
        if (! $event instanceof OneActorChange) {
            return new None();
        }

        return new Some($event->actorId);
    }
}
