<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryResumed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Queue;

#[CommandTest(ResumeTurnDeliveryCommand::class)]
final class ResumeTurnDeliveryTest extends EngineTestCase
{
    /**
     * The inbox the messages were sent to, once it is made.
     */
    private string $inboxId;

    public function test_pressing_resume_twice_queues_the_reply_of_the_waiting_messages_once(): void
    {
        Queue::fake();

        $delivery = $this->waitingDelivery();
        $data = DeliveryVersionData::from(['version' => 1]);

        $this->recordEvents();

        $this->dispatch(new ResumeTurnDeliveryCommand($delivery->id, $data));

        $this->assertThrows(fn () => $this->dispatch(new ResumeTurnDeliveryCommand($delivery->id, $data)), AgentRefused::class);

        $this->assertRaisedTimes(TurnDeliveryResumed::class, 1);

        Queue::assertPushed(ReplyToMessage::class, 1);
        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->messageId === 'message-2');
    }

    public function test_a_wait_whose_messages_a_later_turn_took_ends_and_offers_no_resume(): void
    {
        $delivery = $this->waitingDelivery();

        $observation = DeliveryObservation::from([
            'causeKey' => 'inbox:inbox-1:message-3',
            'messageIds' => [
                'message-1',
                'message-2',
                'message-3',
            ],
            'status' => TurnDeliveryStatus::Accepted,
        ]);

        $this->dispatch(new RecordTurnDeliveryCommand($delivery->actor_id, $this->inboxId(), $observation));

        $this->assertTrue(TurnDelivery::query()->whereKey($delivery->id)->option()->isEmpty());

        $this->assertThrows(
            fn () => $this->dispatch(new ResumeTurnDeliveryCommand($delivery->id, DeliveryVersionData::from(['version' => 2]))),
            ModelNotFoundException::class,
        );
    }

    /**
     * Two messages whose turn gave up, waiting for Resume.
     */
    private function waitingDelivery(): TurnDelivery
    {
        $observation = DeliveryObservation::from([
            'causeKey' => 'inbox:inbox-1:message-2',
            'messageIds' => [
                'message-1',
                'message-2',
            ],
            'status' => TurnDeliveryStatus::Waiting,
            'reason' => 'The folder is not ready.',
        ]);

        $id = $this->dispatch(new RecordTurnDeliveryCommand($this->actor()->getKey(), $this->inboxId(), $observation))->id;

        return TurnDelivery::query()->findOrFail($id);
    }

    /**
     * The inbox the messages were sent to, made the first time it is asked for.
     */
    private function inboxId(): string
    {
        return $this->inboxId ??= $this->domain(InboxesApi::class)->create('Deliveries')->id;
    }
}
