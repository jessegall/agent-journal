<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Models;

use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[Tests(TurnDelivery::class)]
final class TurnDeliveryTest extends EngineTestCase
{
    use PrunesRecords;

    public function test_old_taken_deliveries_go_and_one_of_each_inbox_and_those_that_wait_stay(): void
    {
        $actorId = $this->actor()->actorId();
        $firstInboxId = $this->domain(InboxesApi::class)->create('First')->id;
        $secondInboxId = $this->domain(InboxesApi::class)->create('Second')->id;

        $deliveries = [
            [$firstInboxId, 'only', TurnDeliveryStatus::Accepted],
            [$secondInboxId, 'waiting', TurnDeliveryStatus::Waiting],
            [$secondInboxId, 'old', TurnDeliveryStatus::Accepted],
            [$secondInboxId, 'older-kept', TurnDeliveryStatus::Accepted],
            [$secondInboxId, 'newest', TurnDeliveryStatus::Accepted],
        ];

        foreach ($deliveries as [$inboxId, $key, $status]) {
            $observation = new DeliveryObservation($key, [$key], $status);

            $this->dispatch(new RecordTurnDeliveryCommand($actorId, $inboxId, $observation));
        }

        $this->pruneKeeping(TurnDelivery::KEPT, 1);

        $kept = TurnDelivery::query()->orderBy('id')->pluck('cause_key')->all();

        $this->assertSame(['only', 'waiting', 'older-kept', 'newest'], $kept);
    }
}
