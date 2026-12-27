<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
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
}
