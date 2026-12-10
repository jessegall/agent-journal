<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * Deleting an agent retires it and takes it out of every list, while its row and sessions stay.
 */
#[TestsCommand(DeleteAgentCommand::class)]
final class DeleteAgentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_deleted_agent_is_retired_and_left_out_of_lists_but_keeps_its_record(): void
    {
        $this->journal->owner()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asOwner(new DeleteAgentCommand($writer->id));

        $deleted = AgentResolver::option($writer->id)->resolve()->get();
        $this->assertTrue($deleted->isRetired());
        $this->assertTrue($deleted->isDeleted());
        $this->assertNull(AgentResolver::one($writer->id)->resolve()->liveSession);
        $this->assertFalse(Agent::query()->notDeleted()->whereKey($writer->id)->exists());
    }

    public function test_deleting_an_agent_twice_keeps_its_first_deletion_time(): void
    {
        $this->journal->owner()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->asOwner(new DeleteAgentCommand($writer->id));
        $first = AgentResolver::option($writer->id)->resolve()->get()->deleted_at;

        $this->travel(5)->minutes();
        $this->journal->asOwner(new DeleteAgentCommand($writer->id));

        $this->assertEquals($first, AgentResolver::option($writer->id)->resolve()->get()->deleted_at);
    }
}
