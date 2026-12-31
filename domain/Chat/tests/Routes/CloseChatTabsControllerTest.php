<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\CloseChatTabsController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CloseChatTabsController::class)]
final class CloseChatTabsControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_viewer_keeps_only_the_tab_of_the_chat_and_goes_to_it_from_a_chat_that_closed(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $kept = $this->openInbox('Kept', [$viewer]);
        $first = $this->openInbox('First', [$viewer]);
        $second = $this->openInbox('Second', [$viewer]);

        $this->from("/chats/{$first->id}")
            ->post("/chats/{$kept->id}/close-tabs/others")
            ->assertRedirect("/chats/{$kept->id}");

        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($viewer)->only($kept->id))->isNotEmpty());
        $this->assertFalse($inboxes->findMany(InboxFilters::shownTo($viewer)->only($first->id))->isNotEmpty());
        $this->assertFalse($inboxes->findMany(InboxFilters::shownTo($viewer)->only($second->id))->isNotEmpty());
    }

    public function test_closing_all_from_an_open_chat_leads_to_the_list(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/close-tabs/all")
            ->assertRedirect(route('chats.index'));

        $shown = $this->domain(InboxesApi::class)->findMany(InboxFilters::shownTo($viewer)->only($chat->id));

        $this->assertTrue($shown->isEmpty());
    }
}
