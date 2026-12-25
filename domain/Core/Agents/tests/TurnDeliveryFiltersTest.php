<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\TurnDeliveryFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TurnDeliveryFilters::class)]
final class TurnDeliveryFiltersTest extends EngineTestCase
{
    public function test_the_newest_delivery_of_each_actor_that_waits_in_the_inbox_is_found(): void
    {
        $first = $this->actor();
        $second = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $inboxes->create('Deliveries')->id;
        $otherId = $inboxes->create('Elsewhere')->id;

        $this->record($first, $inboxId, 'message-1');

        $newest = $this->record($first, $inboxId, 'message-2');

        $this->record($first, $otherId, 'message-3');
        $this->record($second, $inboxId, 'message-4', TurnDeliveryStatus::Accepted);

        $found = $this->domain(AgentsApi::class)->findTurnDeliveries(
            TurnDeliveryFilters::newestWaitingIn($inboxId, [$first->actorId(), $second->actorId()]),
        );

        $this->assertSame([$newest], $found->keys()->all());
    }

    /**
     * Records what became of the message for the actor, and gives the id of its delivery.
     */
    private function record(
        Actor $actor,
        string $inboxId,
        string $messageId,
        TurnDeliveryStatus $status = TurnDeliveryStatus::Waiting,
    ): string {
        $observation = new DeliveryObservation("inbox:{$inboxId}:{$messageId}", [$messageId], $status);

        return $this->dispatch(new RecordTurnDeliveryCommand($actor->actorId(), $inboxId, $observation))->id;
    }
}
