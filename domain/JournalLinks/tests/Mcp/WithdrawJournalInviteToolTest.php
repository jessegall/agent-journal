<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\JournalLinks\Mcp\Tools\WithdrawJournalInviteTool;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawJournalInviteTool::class)]
final class WithdrawJournalInviteToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsJournalLinks;

    public function test_an_agent_cancels_an_invite_it_made_and_none_of_another(): void
    {
        $other = $this->invite($this->newActor());
        $this->actor();
        $agent = $this->agentActor();
        $invite = $this->invite($agent);

        $this->asActor($agent, function () use ($invite, $other): void {
            JournalServer::tool(WithdrawJournalInviteTool::class, ['invite' => $invite->id])->assertHasNoErrors();

            JournalServer::tool(WithdrawJournalInviteTool::class, ['invite' => $other->id])
                ->assertHasErrors([__('core.policy.unavailable')]);
        });

        $this->assertTrue($invite->refresh()->refusal()->isDefined());
        $this->assertTrue($other->refresh()->refusal()->isEmpty());

        JournalServer::tool(WithdrawJournalInviteTool::class, ['invite' => $other->id])->assertHasNoErrors();
    }
}
