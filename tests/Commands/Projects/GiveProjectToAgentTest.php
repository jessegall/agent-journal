<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Events\AgentProjectAssigned;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner gives an agent a project's verified folder: an idle agent works there from its next start, the same
 * project and mode again changes nothing even while a session runs, a change while a session runs is refused, and a
 * mode the folder does not offer or a project without a folder is refused.
 */
#[TestsCommand(GiveProjectToAgentCommand::class)]
final class GiveProjectToAgentTest extends TestCase
{
    use RefreshHookDatabase;

    private string $projectId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard', 'plain' => '/srv/plain'])
            ->agent('Writer')
            ->idleAgent('Reader');
        $this->projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
    }

    public function test_an_idle_agent_works_in_the_folder_in_the_mode_given(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $revision = $reader->project_revision;

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Worktree));

        $reader->refresh();
        $this->assertSame($this->projectId, $reader->project_id);
        $this->assertSame(WorkspaceMode::Worktree, $reader->workspace_mode);
        $this->assertSame($revision + 1, $reader->project_revision);
    }

    public function test_the_same_project_and_mode_again_changes_nothing_even_while_a_session_runs(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));
        $this->journal->startSession('Reader', 'Reader at work')->observeEvents(AgentProjectAssigned::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));

        $this->journal->assertEventCount(AgentProjectAssigned::class, 0);
    }

    public function test_an_agent_with_a_running_session_is_refused_a_new_folder(): void
    {
        $writer = $this->journal->agentCalled('Writer');

        $this->expectException(AgentProjectChangeRefused::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $writer->id, WorkspaceMode::Direct));
    }

    public function test_a_worktree_on_a_folder_that_offers_none_is_refused(): void
    {
        $plain = $this->journal->readyFolder('plain', 'Plain', allowsWorktrees: false);
        $reader = $this->journal->agentCalled('Reader');

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($plain->project_id, $reader->id, WorkspaceMode::Worktree));
    }

    public function test_a_project_without_an_exported_folder_is_refused(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $localId = $this->localProject()->id;

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($localId, $reader->id, WorkspaceMode::Direct));
    }
}
