<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\KeepOnlyChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepOnlyChatTabController::class)]
final class KeepOnlyChatTabControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_viewer_keeps_only_the_tab_of_the_chat(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $kept = $this->openInbox('Kept', [$viewer]);
        $first = $this->openInbox('First', [$viewer]);
        $second = $this->openInbox('Second', [$viewer]);

        $this->from("/chats/{$kept->id}")
            ->post("/chats/{$kept->id}/close-others")
            ->assertRedirect("/chats/{$kept->id}");

        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($viewer)->only($kept->id))->isNotEmpty());
        $this->assertFalse($inboxes->findMany(InboxFilters::shownTo($viewer)->only($first->id))->isNotEmpty());
        $this->assertFalse($inboxes->findMany(InboxFilters::shownTo($viewer)->only($second->id))->isNotEmpty());
    }
}
