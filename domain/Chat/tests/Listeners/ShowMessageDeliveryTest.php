<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Options\Some;
use App\Http\Live\LiveGroup;
use Domain\Chat\Broadcasts\ChatDeliveryShown;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Listeners\ShowMessageDelivery;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowMessageDelivery::class)]
final class ShowMessageDeliveryTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_message_the_agent_reads_changes_on_the_page_of_its_writer_without_a_request(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $message = $inboxes->send($chatId, 'Did it pass?');
        $live = $this->get("/chats/{$chatId}")->viewData('page')['liveProps'];

        Event::fake([ChatDeliveryShown::class]);

        $this->asActor($agent, static fn () => $inboxes->read([$chatId], [$message->id => $message->version]));

        $shown = Event::dispatched(ChatDeliveryShown::class)->sole()[0];

        $this->assertSame([$user->actorId(), $message->id], [$shown->viewerId, $shown->messageId]);
        $this->assertSame(MessageDelivery::Read, $shown->delivery->state);
        $this->assertFalse($shown->isReadByViewer);

        $read = new MessageRead($chatId, $message->id, $agent->actorId(), isShown: true, isCounted: false);
        $names = array_map(static fn (string $name): string => ".{$name}", LiveGroup::broadcastNamesOf($read));

        foreach (['newestEntries', 'missedReplies', 'agentBar'] as $value) {
            $events = array_merge(...array_column($live[$value]['listeners'], 'events'));

            $this->assertSame([], array_intersect($names, $events), "{$value} is read again for it.");
        }
    }

    public function test_a_reply_the_user_reads_is_missed_no_more(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $question = $inboxes->send($chatId, 'Did it pass?');
        $reply = $this->asActor($agent, static fn () => $inboxes->send($chatId, 'It did.', new Some($question->id)));

        Event::fake([ChatDeliveryShown::class]);

        $inboxes->read([$chatId], [$reply->id => $reply->version]);

        $shown = Event::dispatched(ChatDeliveryShown::class)->sole()[0];

        $this->assertSame([$user->actorId(), $reply->id], [$shown->viewerId, $shown->messageId]);
        $this->assertTrue($shown->isReadByViewer);
    }
}
