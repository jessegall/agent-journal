<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordTurnDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Records where the delivery of a batch of an agent's waiting messages stands; only the agent's turn sends it.
 *
 * @extends Command<TurnDeliveryResource>
 */
final readonly class RecordTurnDeliveryCommand extends Command implements InternalCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public DeliveryObservation $observation,
    ) {}
}
