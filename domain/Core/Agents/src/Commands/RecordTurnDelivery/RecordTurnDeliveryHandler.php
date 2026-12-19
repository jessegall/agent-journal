<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordTurnDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\MessageFilters;

#[Handles(RecordTurnDeliveryCommand::class)]
final readonly class RecordTurnDeliveryHandler extends CommandHandler
{
    public function __construct(private Inboxes $inboxes) {}

    /**
     * Records the observation on the agent's delivery of the batch, locked first; a batch taken opens its messages and keeps the earlier
     * waiting deliveries that held its messages to the ones it did not take.
     */
    public function handle(RecordTurnDeliveryCommand $command, Actor $actor, InboxContract $inbox): TurnDelivery
    {
        $observation = $command->observation;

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

            $this->inboxes->findMessages(MessageFilters::inInbox($command->inboxId)->only($observation->messageIds));
        }

        return $delivery;
    }
}
