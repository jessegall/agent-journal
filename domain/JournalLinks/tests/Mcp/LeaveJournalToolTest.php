<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Mcp\Tools\LeaveJournalTool;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeaveJournalTool::class)]
final class LeaveJournalToolTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_shared_chat_is_left_by_its_inbox(): void
    {
        $link = $this->hostLink($this->actor());

        JournalServer::tool(LeaveJournalTool::class, ['inbox' => $link->inbox_id->get()])->assertHasNoErrors();

        $this->assertTrue($link->refresh()->state->is(JournalLinkStatus::Ended));
    }

    public function test_the_shared_chat_of_somebody_else_is_not_left(): void
    {
        $link = $this->hostLink($this->newActor());

        $this->actor();

        JournalServer::tool(LeaveJournalTool::class, ['inbox' => $link->inbox_id->get()])
            ->assertHasErrors([__('journal-links.mcp.leave.none')]);

        $this->assertTrue($link->refresh()->state->is(JournalLinkStatus::Active));
    }
}
