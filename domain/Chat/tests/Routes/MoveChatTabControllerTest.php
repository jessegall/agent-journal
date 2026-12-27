<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\MoveChatTabController;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveChatTabController::class)]
final class MoveChatTabControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_tab_dropped_beside_a_deleted_chat_goes_back_with_the_reason(): void
    {
        $this->withExceptionHandling();

        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', $viewer);
        $deleted = $this->openInbox('Gone', $viewer);

        $this->dispatch(new DeleteInboxCommand($deleted->id));

        $this->from("/chats/{$chat->id}")
            ->post(route('chats.move', $chat->id), ['after' => $deleted->id])
            ->assertRedirect("/chats/{$chat->id}")
            ->assertSessionHasErrors();
    }
}
