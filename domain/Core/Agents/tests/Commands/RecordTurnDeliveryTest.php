<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\TurnDelivery;

#[CommandTest(RecordTurnDeliveryCommand::class)]
final class RecordTurnDeliveryTest extends EngineTestCase
{
    public function test_a_delivery_moves_from_sending_to_accepted_one_version_at_a_time(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, 'inbox-1', $this->observed(TurnDeliveryStatus::Sending)));
        $this->dispatch(new RecordTurnDeliveryCommand($actorId, 'inbox-1', $this->observed(TurnDeliveryStatus::Accepted)));

        $delivery = TurnDelivery::query()->sole();

        $this->assertSame([TurnDeliveryStatus::Accepted, 2], [$delivery->status, $delivery->version]);
    }

    public function test_a_delivery_never_goes_back(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, 'inbox-1', $this->observed(TurnDeliveryStatus::Accepted)));

        $this->assertThrows(
            fn () => $this->dispatch(new RecordTurnDeliveryCommand($actorId, 'inbox-1', $this->observed(TurnDeliveryStatus::Sending))),
            AgentRefused::class,
        );
    }

    /**
     * What a turn observed of the delivery of two messages.
     */
    private function observed(TurnDeliveryStatus $status): DeliveryObservation
    {
        return DeliveryObservation::from([
            'causeKey' => 'inbox:inbox-1:message-2',
            'messageIds' => [
                'message-1',
                'message-2',
            ],
            'status' => $status,
        ]);
    }
}
