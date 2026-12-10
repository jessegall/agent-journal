<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Commands\PrepareSessionWorkspaces\PrepareSessionWorkspacesCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A session's workspaces are got ready before its container starts: a session in no project needs nothing, and a
 * project whose folder is no longer ready, or whose folder the host does not export, refuses the start. Making the
 * worktree and reading Git on a real folder is proven against Docker in ProjectWorktreeServiceTest.
 */
#[TestsCommand(PrepareSessionWorkspacesCommand::class)]
final class PrepareSessionWorkspacesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_in_no_project_needs_nothing(): void
    {
        $sessionId = $this->journal->owner()->installProfiles()->idleAgent('Main')->startSession('Main', 'First')->sessionOf('Main')->id;

        $this->journal->asSystem(new PrepareSessionWorkspacesCommand($sessionId));

        $this->assertCount(0, $this->journal->sessionOf('Main')->projects);
    }

    public function test_a_project_whose_folder_is_no_longer_ready_refuses_the_start(): void
    {
        $this->journal->owner()->installProfiles()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Main');
        $folder = $this->journal->readyFolder('orchard', 'Orchard');
        $agentId = $this->journal->agentCalled('Main')->id;
        $this->journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $agentId, WorkspaceMode::Direct));
        $sessionId = $this->journal->startSession('Main', 'First')->sessionOf('Main')->id;
        $folder->remove();

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asSystem(new PrepareSessionWorkspacesCommand($sessionId));
    }

    public function test_a_folder_the_host_does_not_export_refuses_the_start(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Main');
        $folder = $this->journal->readyFolder('orchard', 'Orchard');
        $agentId = $this->journal->agentCalled('Main')->id;
        $this->journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $agentId, WorkspaceMode::Worktree));
        $sessionId = $this->journal->startSession('Main', 'First')->sessionOf('Main')->id;

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asSystem(new PrepareSessionWorkspacesCommand($sessionId));
    }
}
