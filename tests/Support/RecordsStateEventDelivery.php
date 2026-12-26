<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use Illuminate\Support\Collection;

/**
 * Records which actors get a command for an event while letting their stacks handle it.
 */
trait RecordsStateEventDelivery
{
    /**
     * The actors that receive new commands for the given kind of event.
     *
     * @param  class-string<BusMessage>  $event
     * @return Collection<int, string>
     */
    private function recordStateEventDelivery(string $event): Collection
    {
        /**
         * @var Collection<int, string> $actorIds
         */
        $actorIds = new Collection();
        $bus = $this->app->make(CommandBus::class);
        $recorder = $this->createStub(CommandBus::class);

        $recorder->method('dispatch')->willReturnCallback(
            static function (Command $command) use ($event, $actorIds, $bus): mixed {
                if ($command instanceof ListenEventCommand && $command->event instanceof $event) {
                    $actorIds->push($command->actorId);
                }

                return $bus->dispatch($command);
            },
        );

        $this->app->when(DeliverEventToStateStack::class)->needs(CommandBus::class)
            ->give(static fn (): CommandBus => $recorder);

        return $actorIds;
    }
}
