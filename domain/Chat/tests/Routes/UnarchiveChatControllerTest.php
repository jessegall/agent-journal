<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\UnarchiveChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UnarchiveChatController::class)]
final class UnarchiveChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_chat_comes_back_from_the_archive(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $inboxes->archive($chat->id);

        $this->from('/chats')->post("/chats/{$chat->id}/unarchive")->assertRedirect('/chats');

        $this->assertFalse($inboxes->findOrFailById($chat->id)->isArchived);
    }
}
