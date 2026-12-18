<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordTurnDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(RecordTurnDeliveryCommand::class)]
final readonly class RecordTurnDeliveryHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Records the observation on the agent's delivery of the batch, locked first; a batch taken also keeps the earlier
     * waiting deliveries that held its messages to the ones it did not take.
     */
    public function handle(RecordTurnDeliveryCommand $command, Actor $actor): TurnDelivery
    {
        $observation = $command->observation;

        $inbox = $this->inboxes->findOrFail($command->inboxId);
        $delivery = TurnDelivery::record($actor, $inbox, $observation);

        if ($observation->status->is(TurnDeliveryStatus::Accepted)) {
            $waitingDeliveries = TurnDelivery::query()
                ->forActor($actor)
                ->inInbox($command->inboxId)
                ->waiting()
                ->containingAny($observation->messageIds)
                ->lockForUpdate()
                ->get();

            foreach ($waitingDeliveries as $waiting) {
                $waiting->retainWaiting($observation);
            }
        }

        return $delivery;
    }
}
