<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\CloseChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CloseChatController::class)]
final class CloseChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_viewer_closes_the_tab_of_the_chat_and_a_new_browser_begins_without_it(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/close")
            ->assertRedirect("/chats/{$chat->id}");

        $shown = $this->domain(InboxesApi::class)->findMany(InboxFilters::shownTo($viewer)->only($chat->id));

        $this->assertTrue($shown->isEmpty());

        $this->get('/last-chat')->assertRedirect('/chats');
    }

    public function test_a_chat_the_viewer_is_no_member_of_has_no_tab_to_close(): void
    {
        $this->actor();

        $chat = $this->openInbox('Theirs', [$this->newActor()]);

        $this->withExceptionHandling()->actingAs($this->newActor());

        $this->post("/chats/{$chat->id}/close")->assertSessionHasErrors();
    }
}
