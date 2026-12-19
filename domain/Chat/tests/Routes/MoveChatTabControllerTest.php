<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\MoveChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Tests(MoveChatTabController::class)]
final class MoveChatTabControllerTest extends EngineTestCase
{
    public function test_a_tab_dropped_beside_a_deleted_chat_goes_back_with_the_reason(): void
    {
        $this->withExceptionHandling();

        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create('Talk', $viewer);
        $deleted = $inboxes->create('Gone', $viewer);

        $inboxes->delete($deleted->id);

        $this->from("/chats/{$chat->id}")
            ->post(route('chats.move', $chat->id), ['after' => $deleted->id])
            ->assertRedirect("/chats/{$chat->id}")
            ->assertSessionHasErrors();
    }
}
