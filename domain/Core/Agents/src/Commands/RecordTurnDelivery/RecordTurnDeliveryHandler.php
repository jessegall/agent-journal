<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordTurnDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\TurnDelivery;

#[Handles(RecordTurnDeliveryCommand::class)]
final readonly class RecordTurnDeliveryHandler extends CommandHandler
{
    /**
     * Records the observation on the batch's delivery, locked first.
     */
    public function handle(RecordTurnDeliveryCommand $command, Actor $actor): TurnDelivery
    {
        $prior = TurnDelivery::query()->forCause($command->observation->causeKey)->lockForUpdate()->option();

        return TurnDelivery::record($prior, $actor, $command->inboxId, $command->observation);
    }
}
