<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Chat\Tests\Support\SeedsUnreadMessages;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenChatController::class)]
final class OpenChatControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsUnreadMessages;

    public function test_opening_a_chat_shows_its_closed_tab_again(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $inboxes->hide($chat->id);

        $this->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($viewer)->only($chat->id))->isNotEmpty());
    }

    public function test_only_opening_a_chat_reads_its_messages_and_never_loading_its_page_ahead(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $chat = $this->openInbox('Talk', [$viewer, $writer]);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($chat->id, 'Hello'));

        $this->app->forgetScopedInstances();

        $this->withHeader('Purpose', 'prefetch')->get("/chats/{$chat->id}")->assertOk();

        $this->assertSame(1, $this->unreadCountOf($chat->id, $viewer));

        $this->app->forgetScopedInstances();

        $this->withoutHeader('Purpose')->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertSame(0, $this->unreadCountOf($chat->id, $viewer));
    }

    #[WritesRecords('more messages than a query may give, which take long to send one by one')]
    public function test_a_chat_with_more_unread_messages_than_a_query_may_give_opens(): void
    {
        $viewer = $this->actor();
        $writer = $this->agentActor();
        $chat = $this->openInbox('Talk', [$viewer, $writer]);

        $this->writeUnread($chat->id, $writer, $viewer, 501);
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertSame(0, DB::table('awaited_readers')->where('actor_id', $viewer->actorId())->count());
    }

    #[WritesRecords('more messages than a query may give, which take long to send one by one')]
    public function test_the_page_of_such_a_chat_opens_too_and_its_messages_count_as_read(): void
    {
        $viewer = $this->actor();
        $writer = $this->agentActor();
        $chat = $this->openInbox('Talk', [$viewer, $writer]);

        $this->writeUnread($chat->id, $writer, $viewer, 501);
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.24.text', 'Line 501'));

        $this->assertSame(0, DB::table('awaited_readers')->where('actor_id', $viewer->actorId())->count());
    }

    private function unreadCountOf(string $chatId, Actor $reader): int
    {
        $filters = MessageFilters::inInbox($chatId)->unreadBy($reader);

        return $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders())->count();
    }
}
