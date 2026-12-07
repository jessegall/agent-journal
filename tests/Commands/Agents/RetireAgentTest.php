<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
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

    public function test_an_agent_never_retires_itself(): void
    {
        $this->journal->owner()->installInboxes()->agent('Lead');
        $lead = $this->journal->agentCalled('Lead');

        $this->assertThrows(
            fn () => $this->journal->actAs('Lead')->run(new RetireAgentCommand($lead->id)),
            ActorNotAllowed::class,
        );
        $this->assertFalse(AgentResolver::one($lead->id)->resolve()->isRetired());
    }
}
