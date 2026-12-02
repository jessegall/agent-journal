<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Projects\Project;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Exceptions\ProjectInUse;
use App\States\Data\StackTarget;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner sets an agent's access to an exported project: read only grants its verified folder, off takes the grant
 * away, writable only on a folder that passed the write check, a folder not ready is refused, and an agent working in
 * the project refuses the change.
 */
#[TestsCommand(EditProjectGrantCommand::class)]
final class EditProjectGrantTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private string $projectId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer');
        $this->projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
    }

    public function test_read_only_grants_the_verified_folder_and_off_takes_it_away(): void
    {
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asOwner(new EditProjectGrantCommand($this->projectId, $writer->id, ProjectAccessSetting::ReadOnly));

        $this->assertSame(
            ProjectAccess::ReadOnly,
            AgentProjectGrant::findOneOfAgentIn($writer->id, $this->projectId)?->access,
        );

        $this->journal->asOwner(new EditProjectGrantCommand($this->projectId, $writer->id, ProjectAccessSetting::Off));

        $this->assertNull(AgentProjectGrant::findOneOfAgentIn($writer->id, $this->projectId));
    }

    public function test_writable_access_is_refused_on_a_folder_that_failed_the_write_check(): void
    {
        $writer = $this->journal->agentCalled('Writer');

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new EditProjectGrantCommand($this->projectId, $writer->id, ProjectAccessSetting::Writable));
    }

    public function test_writable_access_is_granted_on_a_folder_that_passed_the_write_check(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $books = $this->journal->exportFolders(['books' => '/srv/books'])->readyFolder('books', 'Books', true)->project_id;

        $this->journal->asOwner(new EditProjectGrantCommand($books, $writer->id, ProjectAccessSetting::Writable));

        $this->assertSame(ProjectAccess::Writable, AgentProjectGrant::findOneOfAgentIn($writer->id, $books)?->access);
    }

    public function test_a_project_without_a_ready_folder_is_refused(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $plain = $this->journal->createProject('Plain');

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new EditProjectGrantCommand($plain->id, $writer->id, ProjectAccessSetting::ReadOnly));
    }

    public function test_an_agent_working_in_the_project_refuses_the_change(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->pushState('Writer', $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            $this->projectId,
            Project::resolveContainerFolderOf($this->projectId),
            ProjectAccess::ReadOnly,
            0,
        )));

        $this->expectException(ProjectInUse::class);

        $this->journal->asOwner(new EditProjectGrantCommand($this->projectId, $writer->id, ProjectAccessSetting::ReadOnly));
    }

    public function test_a_worktree_is_granted_only_where_the_folder_offers_worktrees(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $plain = $this->journal->exportFolders(['plain' => '/srv/plain'])->readyFolder('plain', 'Plain', allowsWorktrees: false);

        $this->journal->asOwner(new EditProjectGrantCommand(
            $this->projectId,
            $writer->id,
            ProjectAccessSetting::ReadOnly,
            WorkspaceMode::Worktree,
        ));

        $this->assertSame(
            WorkspaceMode::Worktree,
            AgentProjectGrant::findOneOfAgentIn($writer->id, $this->projectId)?->workspace->mode,
        );
        $this->assertThrows(
            fn () => $this->journal->asOwner(new EditProjectGrantCommand(
                $plain->project_id,
                $writer->id,
                ProjectAccessSetting::ReadOnly,
                WorkspaceMode::Worktree,
            )),
            ProjectFolderRefused::class,
        );
    }
}
