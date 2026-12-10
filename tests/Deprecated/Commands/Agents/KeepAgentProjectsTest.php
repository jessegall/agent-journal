<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\KeepAgentProjects\KeepAgentProjectsCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent keeps the set of projects it is given and works in its main one.
 */
#[TestsCommand(KeepAgentProjectsCommand::class)]
final class KeepAgentProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_agent_keeps_its_projects(): void
    {
        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Reader');
        $projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
        $reader = $this->journal->agentCalled('Reader');
        $projects = $reader->project_set->withProject($projectId, WorkspaceMode::Direct);

        $this->journal->asSystem(new KeepAgentProjectsCommand($reader->id, $projects));

        $kept = AgentResolver::one($reader->id)->resolve();
        $this->assertSame($projectId, $kept->project_id);
        $this->assertSame([$projectId], $kept->projectRecords->pluck('project_id')->all());
    }
}
