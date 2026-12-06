<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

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

        $this->assertTrue(AgentResolver::optionalById($writer->id)->resolve()->get()->isRetired());
        $this->assertNull(AgentSessionResolver::liveFor($writer->id)->optional()->resolve()->getOrElse(null));
    }
}
