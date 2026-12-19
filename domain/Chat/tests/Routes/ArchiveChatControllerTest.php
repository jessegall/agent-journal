<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\ArchiveChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Tests(ArchiveChatController::class)]
final class ArchiveChatControllerTest extends EngineTestCase
{
    public function test_the_chat_goes_to_the_archive_and_its_page_stays_open(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/archive")->assertRedirect("/chats/{$chat->id}");

        $this->assertTrue($inboxes->findOrFail($chat->id)->isArchived);
    }
}
