<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\KeepOnlyChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Tests(KeepOnlyChatTabController::class)]
final class KeepOnlyChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_keeps_only_the_tab_of_the_chat(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $kept = $inboxes->create(label: 'Kept', members: [$viewer]);
        $first = $inboxes->create(label: 'First', members: [$viewer]);
        $second = $inboxes->create(label: 'Second', members: [$viewer]);

        $this->from("/chats/{$kept->id}")->post("/chats/{$kept->id}/close-others")->assertRedirect("/chats/{$kept->id}");

        $this->assertTrue($inboxes->exists($kept->id, InboxFilters::shownTo($viewer)));
        $this->assertFalse($inboxes->exists($first->id, InboxFilters::shownTo($viewer)));
        $this->assertFalse($inboxes->exists($second->id, InboxFilters::shownTo($viewer)));
    }
}
