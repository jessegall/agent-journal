<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Http\Live\LiveGroup;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Broadcasts\BulkReceiverShown;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Listeners\ShowBulkDelivery;
use Domain\Chat\Tests\Support\SendsBulkMessages;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Events\MessageRead;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowBulkDelivery::class)]
final class ShowBulkDeliveryTest extends EngineTestCase
{
    use SendsBulkMessages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $this->openSenderChat();
    }

    public function test_every_receiver_comes_as_its_own_line_and_the_page_reads_the_card_once(): void
    {
        [$child] = $this->startedChild();
        $agents = [$child, $this->otherAgent(), $this->otherAgent()];

        $live = $this->get(route('chats.show', $this->chatId))->viewData('page')['liveProps'];
        $entryEvents = array_merge(...array_column($live['newestEntries']['listeners'], 'events'));

        Event::fake([BulkReceiverShown::class, RecordsChanged::class]);

        $this->sendToAll($agents);

        $lines = Event::dispatched(BulkReceiverShown::class)->map(static fn (array $sent): object => $sent[0]);

        $this->assertSame(array_column($agents, 'name'), $lines->pluck('receiver.author.name')->all());
        $this->assertSame([$this->chatId], $lines->pluck('inboxId')->unique()->values()->all());
        $this->assertSame([[$this->user->actorId()]], $lines->pluck('viewerIds')->unique()->values()->all());

        $readsOfEntries = Event::dispatched(RecordsChanged::class)
            ->map(static fn (array $sent): string => ".{$sent[0]->group}")
            ->filter(static fn (string $name): bool => in_array($name, $entryEvents, true));

        $this->assertCount(1, $readsOfEntries, 'The page reads its entries for the card, and not for each receiver.');
    }

    public function test_a_line_that_is_read_or_answered_comes_by_itself_and_nothing_is_read_again(): void
    {
        [$child, $childInboxId] = $this->startedChild();

        $this->sendToAll([$child, $this->otherAgent()]);

        [$ofChild] = $this->entriesInChat()[0]['receivers'];

        Event::fake([BulkReceiverShown::class]);

        $this->readAs($child, $childInboxId, $ofChild['messageId']);
        $this->answerAs($child, $childInboxId, 'Merged.', $ofChild['messageId']);

        $lines = Event::dispatched(BulkReceiverShown::class)->map(static fn (array $sent): object => $sent[0]);

        $this->assertSame([$ofChild['messageId']], $lines->pluck('receiver.messageId')->unique()->values()->all());
        $this->assertSame(
            [MessageDelivery::Read, MessageDelivery::Replied],
            $lines->pluck('receiver.delivery.state')->all(),
        );

        $live = $this->get(route('chats.show', $this->chatId))->viewData('page')['liveProps'];
        $read = new MessageRead($childInboxId, $ofChild['messageId'], $child->actorId, isShown: true, isCounted: true);
        $names = array_map(static fn (string $name): string => ".{$name}", LiveGroup::broadcastNamesOf($read));

        foreach (['newestEntries', 'agentMessageStates'] as $value) {
            $events = array_merge(...array_column($live[$value]['listeners'], 'events'));

            $this->assertSame([], array_intersect($names, $events), "{$value} is read again for it.");
        }
    }
}
