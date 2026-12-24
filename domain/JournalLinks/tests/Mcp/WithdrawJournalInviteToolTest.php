<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Mcp\Tools\WithdrawJournalInviteTool;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(WithdrawJournalInviteTool::class)]
final class WithdrawJournalInviteToolTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_an_agent_withdraws_its_own_invite_and_no_other(): void
    {
        $other = $this->invite($this->newActor());
        $own = $this->invite($this->actor());

        JournalServer::tool(WithdrawJournalInviteTool::class, ['invite' => $own->id])->assertHasNoErrors();
        JournalServer::tool(WithdrawJournalInviteTool::class, ['invite' => $other->id])
            ->assertHasErrors([__('core.policy.unavailable')]);

        $this->assertTrue($own->refresh()->refusal()->isDefined());
        $this->assertTrue($other->refresh()->refusal()->isEmpty());
    }
}
