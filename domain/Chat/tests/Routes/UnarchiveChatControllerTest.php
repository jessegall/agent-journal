<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\UnarchiveChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Tests(UnarchiveChatController::class)]
final class UnarchiveChatControllerTest extends EngineTestCase
{
    public function test_the_chat_comes_back_from_the_archive(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $inboxes->archive($chat->id);

        $this->from('/chats')->post("/chats/{$chat->id}/unarchive")->assertRedirect('/chats');

        $this->assertFalse($inboxes->findOrFail($chat->id)->isArchived);
    }
}
