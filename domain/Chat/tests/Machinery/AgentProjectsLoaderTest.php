<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Resources\AgentProjectResource;
use App\Deprecated\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\AgentProjectsData;
use Domain\Chat\Http\Loaders\AgentProjectsLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The projects an agent is given, at the revision they were read, beside the projects the owner can give it; an agent
 * with none is given none and is no terminal chat.
 */
#[TestsMachinery(AgentProjectsLoader::class)]
final class AgentProjectsLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_given_projects_are_read_with_the_agents_revision(): void
    {
        $this->journal->owner()->idleAgent('Writer')->exportFolders(['manual' => '/srv/manual']);
        $writer = $this->journal->agentCalled('Writer');
        $folder = $this->journal->readyFolder('manual', 'Manual');
        $given = new AgentProjectSetData(
            [new AgentProjectChoiceData($folder->project_id, WorkspaceMode::Direct)],
            $folder->project_id,
        );
        $this->journal->asOwner(
            new ChangeAgentProjectsCommand($writer->id, readAtRevision: $writer->project_revision, projects: $given),
        );
        $this->journal->actAs('Owner');

        $projects = $this->read('Writer');

        $actual = array_map(fn (AgentProjectResource $project) => $project->projectId, $projects->assigned);
        $this->assertSame(
            [$folder->project_id],
            $actual,
        );
        $this->assertSame(AgentResolver::one($writer->id)->resolve()->project_revision, $projects->revision);
        $this->assertFalse($projects->isTerminal);
    }

    public function test_an_agent_given_nothing_reads_no_projects(): void
    {
        $this->journal->owner()->idleAgent('Writer');
        $this->journal->actAs('Owner');

        $this->assertSame([], $this->read('Writer')->assigned);
    }

    private function read(string $agent): AgentProjectsData
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return $this->app->make(AgentProjectsLoader::class)(AgentInput::validateAndCreate(['agentId' => $agentId]));
    }
}
