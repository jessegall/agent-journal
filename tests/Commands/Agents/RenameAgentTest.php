<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RenameAgent\RenameAgentCommand;
use App\Resolvers\Agents\AgentResolver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RenameAgentCommand::class)]
final class RenameAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_changes_the_agent_name_and_keeps_its_identity(): void
    {
        $agent = $this->journal->owner()->createAgent('Agent 1');

        $this->journal->asOwner(new RenameAgentCommand($agent->id, 'Writer'));

        $this->assertSame('Writer', AgentResolver::oneById($agent->id)->resolve()->name);
    }
}
