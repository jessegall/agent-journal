<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\RenameChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Validation\ValidationException;

#[Tests(RenameChatController::class)]
final class RenameChatControllerTest extends EngineTestCase
{
    public function test_the_chat_gets_the_name_given(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->from('/chats')->post("/chats/{$chat->id}/rename", ['label' => 'Garden'])->assertRedirect('/chats');

        $this->assertSame('Garden', $inboxes->findOrFail($chat->id)->label);
    }

    public function test_a_chat_keeps_its_name_when_none_is_given(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->expectException(ValidationException::class);

        $this->post("/chats/{$chat->id}/rename", ['label' => ' ']);
    }
}
