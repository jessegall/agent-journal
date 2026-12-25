<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\ArchiveChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ArchiveChatController::class)]
final class ArchiveChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_chat_goes_to_the_archive_and_its_page_stays_open(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/archive")->assertRedirect("/chats/{$chat->id}");

        $this->assertTrue($inboxes->findOrFailById($chat->id)->isArchived);
    }
}
