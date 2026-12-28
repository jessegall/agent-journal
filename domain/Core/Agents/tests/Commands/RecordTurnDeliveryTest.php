<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryDeleted;
use Domain\Core\Agents\Events\TurnDeliveryMoved;
use Domain\Core\Agents\Events\TurnDeliveryReduced;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordTurnDeliveryCommand::class)]
final class RecordTurnDeliveryTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The inbox the messages were sent to, once it is made.
     */
    private string $inboxId;

    public function test_a_delivery_moves_from_sending_to_accepted_one_version_at_a_time(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(
            new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Sending)),
        );

        $this->recordEvents();

        $this->dispatch(
            new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Accepted)),
        );

        $delivery = TurnDelivery::query()->sole();

        $this->assertSame([TurnDeliveryStatus::Accepted, 2], [$delivery->status, $delivery->version]);
        $this->assertRaisedTimes(TurnDeliveryMoved::class, 1);
    }

    public function test_messages_the_driver_refused_wait_again_with_the_reason(): void
    {
        $actorId = $this->actor()->actorId();
        $sendingObservation = $this->observed(TurnDeliveryStatus::Sending);

        $refusedObservation = new DeliveryObservation(
            $sendingObservation->causeKey,
            $sendingObservation->messageIds,
            TurnDeliveryStatus::Waiting,
            new Some('The driver did not take them.'),
        );

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $sendingObservation));
        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $refusedObservation));

        $delivery = TurnDelivery::query()->sole();

        $this->assertSame(TurnDeliveryStatus::Waiting, $delivery->status);
        $this->assertSame('The driver did not take them.', $delivery->reason->get());
    }

    public function test_an_accepted_delivery_starts_anew_for_a_message_marked_unread_again(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(
            new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Accepted)),
        );

        $this->dispatch(
            new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $this->observed(TurnDeliveryStatus::Sending)),
        );

        $this->assertSame(TurnDeliveryStatus::Sending, TurnDelivery::query()->sole()->status);
    }

    public function test_the_driver_taking_a_text_that_changed_meanwhile_leaves_the_message_waiting(): void
    {
        $reader = $this->actor();
        $writer = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Bike shop', [$reader, $writer])->id;
        $sent = $this->asActor($writer, fn () => $inboxes->send($inboxId, 'First'));
        $message = $this->asActor($writer, fn () => $inboxes->findMessageById($sent->id)->get());
        $observation = $this->observedOf([$message->id], TurnDeliveryStatus::Accepted);
        $filters = MessageFilters::inInbox($inboxId)->unreadBy($reader);

        $taken = new RecordTurnDeliveryCommand(
            $reader->actorId(),
            $inboxId,
            $observation,
            [$message->id => $message->version],
        );

        $this->asActor($writer, fn () => $this->dispatch(
            new UpdateMessageCommand($inboxId, $message->id, UpdateMessageData::new('Second')),
        ));

        $this->dispatch($taken);
        $this->dispatch($taken);

        $this->assertSame([$message->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_a_retry_holds_only_the_messages_still_waiting(): void
    {
        $actorId = $this->actor()->actorId();
        $waitingObservation = $this->observedOf(['message-1', 'message-2'], TurnDeliveryStatus::Waiting);
        $sendingObservation = $this->observedOf(['message-2'], TurnDeliveryStatus::Sending);

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $waitingObservation));
        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $sendingObservation));

        $this->assertSame(['message-2'], TurnDelivery::query()->sole()->message_ids);
    }

    public function test_two_agents_given_the_same_messages_each_keep_their_own_delivery(): void
    {
        $firstActorId = $this->actor()->actorId();
        $secondActorId = $this->newActor()->actorId();

        $this->dispatch(
            new RecordTurnDeliveryCommand(
                $firstActorId,
                $this->inboxId(),
                $this->observed(TurnDeliveryStatus::Sending),
            ),
        );

        $this->dispatch(
            new RecordTurnDeliveryCommand(
                $secondActorId,
                $this->inboxId(),
                $this->observed(TurnDeliveryStatus::Waiting),
            ),
        );

        $this->assertSame(2, TurnDelivery::query()->count());
    }

    public function test_a_taken_batch_keeps_a_waiting_delivery_to_the_messages_it_did_not_take(): void
    {
        $actorId = $this->actor()->actorId();
        $waitingObservation = $this->observedOf(['message-1', 'message-2'], TurnDeliveryStatus::Waiting);
        $takenObservation = $this->observedOf(['message-2', 'message-3'], TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $waitingObservation));

        $this->recordEvents();

        $this->dispatch(new RecordTurnDeliveryCommand($actorId, $this->inboxId(), $takenObservation));

        $left = TurnDelivery::query()->forCause($waitingObservation->causeKey)->sole();

        $this->assertSame([['message-1'], TurnDeliveryStatus::Waiting, 2], [
            $left->message_ids,
            $left->status,
            $left->version,
        ]);

        $this->assertRaised(TurnDeliveryReduced::class);
    }

    public function test_a_batch_that_took_every_waiting_message_ends_the_wait(): void
    {
        $actorId = $this->actor()->actorId();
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

        return new DeliveryObservation("inbox:inbox-1:{$newestId}", $messageIds, $status);
    }

    /**
     * The inbox the messages were sent to, made the first time it is asked for.
     */
    private function inboxId(): string
    {
        return $this->inboxId ??= $this->openInbox('Deliveries')->id;
    }
}
