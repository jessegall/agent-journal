<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * Retiring an agent ends it for good: a parent's open delegated jobs end as failed and their children stop.
 */
#[TestsCommand(RetireAgentCommand::class)]
final class RetireAgentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_retired_agent_keeps_no_running_session(): void
    {
        $this->journal->owner()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asOwner(new RetireAgentCommand($writer->id));

        $this->assertTrue(AgentResolver::option($writer->id)->resolve()->get()->isRetired());
        $this->assertNull(AgentResolver::one($writer->id)->resolve()->liveSession);
    }

    public function test_an_agent_retires_another_agent(): void
    {
        $this->journal->owner()->installInboxes()->agent('Lead')->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->actAs('Lead')->run(new RetireAgentCommand($writer->id));

        $this->assertTrue(AgentResolver::one($writer->id)->resolve()->isRetired());
    }
}
