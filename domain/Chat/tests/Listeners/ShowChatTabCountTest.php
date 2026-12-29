<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Http\Live\LiveGroup;
use Domain\Chat\Broadcasts\ChatTabCountShown;
use Domain\Chat\Listeners\ShowChatTabCount;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowChatTabCount::class)]
final class ShowChatTabCountTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_message_in_another_chat_brings_its_count_and_the_page_reads_no_tab_again(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $openId = $this->openInbox('Open', [$viewer, $writer])->id;
        $besideId = $this->openInbox('Beside', [$viewer, $writer])->id;
        $layout = $this->get("/chats/{$openId}")->viewData('page')['liveProps']['layout'];
        $events = array_merge(...array_column($layout['listeners'], 'events'));

        Event::listen(function (MessageCreated $created) use ($events): void {
            $names = array_map(static fn (string $name): string => ".{$name}", LiveGroup::broadcastNamesOf($created));

            $this->assertSame([], array_intersect($names, $events));
        });

        Event::fake([ChatTabCountShown::class]);

        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($writer, static fn () => $inboxes->send($besideId, 'One.'));
        $this->asActor($writer, static fn () => $inboxes->send($besideId, 'Two.'));

        $this->assertSame([1, 2], $this->countsFor($viewer->actorId(), $besideId));
        $this->assertSame([0, 0], $this->countsFor($writer->actorId(), $besideId));
    }

    public function test_only_who_reads_a_message_gets_another_count(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $other = $this->newActor();
        $chatId = $this->openInbox('Talk', [$viewer, $writer, $other])->id;
        $inboxes = $this->domain(InboxesApi::class);
        $message = $this->asActor($writer, static fn () => $inboxes->send($chatId, 'One.'));

        Event::fake([ChatTabCountShown::class]);

        $inboxes->read([$chatId], [$message->id => $message->version]);

        $this->assertSame([0], $this->countsFor($viewer->actorId(), $chatId));
        $this->assertSame([], $this->countsFor($other->actorId(), $chatId));
    }

    /**
     * The counts of the chat the user was sent, in their order.
     *
     * @param  string  $viewerId
     * @param  string  $inboxId
     * @return list<int>
     */
    private function countsFor(string $viewerId, string $inboxId): array
    {
        return Event::dispatched(ChatTabCountShown::class)
            ->pluck(0)
            ->where('viewerId', $viewerId)
            ->where('inboxId', $inboxId)
            ->pluck('count')
            ->all();
    }
}
