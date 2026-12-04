<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Dtos\AgentProjectChoice;
use App\Agents\Dtos\AgentProjectSet;
use App\Agents\Models\AgentProject;
use App\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\AgentProjectsStale;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ChangeAgentProjectsCommand::class)]
final class ChangeAgentProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_stale_project_change_leaves_the_newer_choice_in_place(): void
    {
        $this->journal->owner()->idleAgent('Writer')->exportFolders(['manual' => '/srv/manual']);
        $writer = $this->journal->agentCalled('Writer');
        $folder = $this->journal->readyFolder('manual', 'Manual');
        $choice = new AgentProjectChoice($folder->project_id, WorkspaceMode::Direct);
        $assigned = new AgentProjectSet([$choice], $folder->project_id);
        $scratch = new AgentProjectSet([], null);
        $revision = $writer->project_revision;

        $this->journal->asOwner(new ChangeAgentProjectsCommand($writer->id, $revision, $assigned));
        $stale = new ChangeAgentProjectsCommand($writer->id, $revision, $scratch);

        $this->assertThrows(fn () => $this->journal->asOwner($stale), AgentProjectsStale::class);
        $this->assertSame([$folder->project_id], array_column(AgentProject::findOfAgent($writer->id), 'project_id'));
    }
}
