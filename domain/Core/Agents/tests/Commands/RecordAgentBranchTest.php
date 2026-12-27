<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Events\AgentBranchChanged;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordAgentBranchCommand::class)]
final class RecordAgentBranchTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_branch_of_the_agent_changes_and_the_same_one_again_is_no_news(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Agents'));

        $this->recordEvents();

        $this->dispatch(new RecordAgentBranchCommand($agent->id, 'journal/route-reader'));
        $this->assertRaised(
            AgentBranchChanged::class,
            static fn (AgentBranchChanged $changed): bool => $changed->branch === 'journal/route-reader',
        );

        $this->recordEvents();

        $this->dispatch(new RecordAgentBranchCommand($agent->id, 'journal/route-reader'));
        $this->assertNotRaised(AgentBranchChanged::class);
    }
}
