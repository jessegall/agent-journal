<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenChatController::class)]
final class OpenChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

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

    private function unreadCountOf(string $chatId, Actor $reader): int
    {
        $filters = MessageFilters::inInbox($chatId)->unreadBy($reader);

        return $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders())->count();
    }
}
