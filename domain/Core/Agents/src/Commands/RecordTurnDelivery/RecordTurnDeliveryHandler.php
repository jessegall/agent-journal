<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordTurnDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\TurnDelivery;

#[Handles(RecordTurnDeliveryCommand::class)]
final readonly class RecordTurnDeliveryHandler extends CommandHandler
{
    /**
     * Records the observation on the batch's delivery, locked first; a batch taken also settles the earlier waiting
     * deliveries whose messages it held.
     */
    public function handle(RecordTurnDeliveryCommand $command, Actor $actor): TurnDelivery
    {
        $observation = $command->observation;
        $previous = TurnDelivery::query()->forCause($observation->causeKey)->lockForUpdate()->option();
        $delivery = TurnDelivery::record($previous, $actor, $command->inboxId, $observation);

        if ($observation->status->is(TurnDeliveryStatus::Accepted)) {
            $waitingDeliveries = TurnDelivery::query()
                ->ofActor($actor)
                ->inInbox($command->inboxId)
                ->waiting()
                ->lockForUpdate()
                ->get();

            foreach ($waitingDeliveries as $waiting) {
                $waiting->settleWith($observation);
            }
        }

        return $delivery;
    }
}
