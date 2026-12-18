<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryDeleted;
use Domain\Core\Agents\Events\TurnDeliveryMoved;
use Domain\Core\Agents\Events\TurnDeliveryReduced;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\InboxesApi;

#[CommandTest(RecordTurnDeliveryCommand::class)]
final class RecordTurnDeliveryTest extends EngineTestCase
{
    /**
     * The inbox the messages were sent to, once it is made.
     */
    private string $inboxId;

    public function test_a_delivery_moves_from_sending_to_accepted_one_version_at_a_time(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Sending)));

        $this->recordEvents();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Accepted)));

        $delivery = TurnDelivery::query()->sole();

        $this->assertSame([TurnDeliveryStatus::Accepted, 2], [$delivery->status, $delivery->version]);
        $this->assertRaisedTimes(TurnDeliveryMoved::class, 1);
    }

    public function test_a_delivery_never_goes_back(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Accepted)));

        $this->assertThrows(
            fn () => $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Sending))),
            AgentRefused::class,
        );
    }

    public function test_two_agents_given_the_same_messages_each_keep_their_own_delivery(): void
    {
        $firstActorId = $this->actor()->getKey();
        $secondActorId = $this->newActor()->getKey();

        $this->dispatch(new RecordTurnDeliveryCommand($firstActorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Sending)));
        $this->dispatch(new RecordTurnDeliveryCommand($secondActorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Waiting)));

        $this->assertSame(2, TurnDelivery::query()->count());
    }

    public function test_a_taken_batch_keeps_a_waiting_delivery_to_the_messages_it_did_not_take(): void
    {
        $actorId = $this->actor()->getKey();
        $waitingObservation = $this->observedOf(['message-1', 'message-2'], TurnDeliveryStatus::Waiting);
        $takenObservation = $this->observedOf(['message-2', 'message-3'], TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $waitingObservation));

        $this->recordEvents();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $takenObservation));

        $left = TurnDelivery::query()->forCause($waitingObservation->causeKey)->sole();

        $this->assertSame([
            [
                'message-1',
            ],
            TurnDeliveryStatus::Waiting,
            2,
        ], [
            $left->message_ids,
            $left->status,
            $left->version,
        ]);

        $this->assertRaised(TurnDeliveryReduced::class);
    }

    public function test_a_batch_that_took_every_waiting_message_ends_the_wait(): void
    {
        $actorId = $this->actor()->getKey();
        $waitingObservation = $this->observedOf(['message-1'], TurnDeliveryStatus::Waiting);
        $takenObservation = $this->observedOf(['message-1', 'message-2'], TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $waitingObservation));

        $this->recordEvents();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $takenObservation));

        $this->assertSame(1, TurnDelivery::query()->count());
        $this->assertTrue(TurnDelivery::query()->forCause($waitingObservation->causeKey)->option()->isEmpty());
        $this->assertRaised(TurnDeliveryDeleted::class);
    }

    /**
     * What a turn observed of the delivery of two messages.
     */
    private function observed(TurnDeliveryStatus $status): DeliveryObservation
    {
        return $this->observedOf(['message-1', 'message-2'], $status);
    }

    /**
     * What a turn observed of the delivery of the messages, keyed by the newest of them.
     *
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     * @return DeliveryObservation
     */
    private function observedOf(array $messageIds, TurnDeliveryStatus $status): DeliveryObservation
    {
        $newestId = array_last($messageIds);

        return DeliveryObservation::from([
            'causeKey' => "inbox:inbox-1:{$newestId}",
            'messageIds' => $messageIds,
            'status' => $status,
        ]);
    }

    /**
     * The inbox the messages were sent to, made the first time it is asked for.
     */
    private function inboxId(): string
    {
        return $this->inboxId ??= $this->domain(InboxesApi::class)->create('Deliveries')->id;
    }
}
