<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent is given a set of projects: it works in each from then on, its main one first; the same set again changes
 * nothing, and a project without a ready folder is refused.
 */
#[TestsCommand(SetAgentProjectsCommand::class)]
final class SetAgentProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    private string $projectId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Reader');
        $this->projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
    }

    public function test_the_agent_works_in_the_set_and_the_same_set_again_changes_nothing(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $readerId = $reader->id;
        $projects = $reader->project_set->withProject($this->projectId, WorkspaceMode::Direct);

        $isChanged = $this->journal->asSystem(new SetAgentProjectsCommand($readerId, $projects))->get();
        $isChangedAgain = $this->journal->asSystem(new SetAgentProjectsCommand($readerId, $projects))->get();

        $reader = AgentResolver::one($readerId)->resolve();
        $this->assertSame([true, false], [$isChanged, $isChangedAgain]);
        $this->assertSame($this->projectId, $reader->project_id);
        $this->assertSame([$this->projectId], $reader->projectRecords->pluck('project_id')->all());
    }

    public function test_a_project_without_a_ready_folder_is_refused(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $readerId = $reader->id;
        $projects = $reader->project_set->withProject('01kz0000000000000000000000', WorkspaceMode::Direct);

        $this->assertThrows(
            fn () => $this->journal->asSystem(new SetAgentProjectsCommand($readerId, $projects)),
            ProjectFolderRefused::class,
        );
    }
}
