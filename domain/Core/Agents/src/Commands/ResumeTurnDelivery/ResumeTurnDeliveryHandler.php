<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ResumeTurnDelivery;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Generator;

#[Handles(ResumeTurnDeliveryCommand::class)]
final readonly class ResumeTurnDeliveryHandler extends CommandHandler
{
    /**
     * Resumes the delivery once, with the start that failed for it, and queues its turn after the commit.
     */
    public function handle(TurnDelivery $delivery, DeliveryVersionData $data): Generator
    {
        yield new DeliverMessage($delivery->resume($data));

        $failedStart = AgentStart::query()
            ->forActorId($delivery->actor_id)
            ->inInbox($delivery->inbox_id)
            ->withStatus(AgentStartStatus::Failed)
            ->option();

        $failedStart->forAll(static fn (AgentStart $start) => $start->resume());

        return $delivery;
    }
}
