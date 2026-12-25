<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\DeleteChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DeleteChatController::class)]
final class DeleteChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_chat_is_gone_and_its_page_gives_way_to_the_list(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}/activity")->post("/chats/{$chat->id}/delete")->assertRedirect('/chats');

        $this->assertTrue($inboxes->findById($chat->id)->isEmpty());
    }
}
