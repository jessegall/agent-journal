<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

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

        $deleted = AgentResolver::optionalById($writer->id)->resolve()->get();
        $this->assertTrue($deleted->isRetired());
        $this->assertTrue($deleted->isDeleted());
        $this->assertNull(AgentSessionResolver::liveFor($writer->id)->optional()->resolve()->getOrElse(null));
        $this->assertFalse(Agent::query()->notDeleted()->whereKey($writer->id)->exists());
    }

    public function test_deleting_an_agent_twice_keeps_its_first_deletion_time(): void
    {
        $this->journal->owner()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->asOwner(new DeleteAgentCommand($writer->id));
        $first = AgentResolver::optionalById($writer->id)->resolve()->get()->deleted_at;

        $this->travel(5)->minutes();
        $this->journal->asOwner(new DeleteAgentCommand($writer->id));

        $this->assertEquals($first, AgentResolver::optionalById($writer->id)->resolve()->get()->deleted_at);
    }
}
