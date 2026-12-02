<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectFolder;
use App\Projects\Commands\ChooseProjectWorkspace\ChooseProjectWorkspaceCommand;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Exceptions\ProjectInUse;
use App\States\Data\StackTarget;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner removes an exported project: its folder is removed with its record kept, every agent in it leaves, every
 * grant ends, a late answer of its preparation changes nothing, and an agent working in it refuses the removal.
 */
#[TestsCommand(RemoveProjectCommand::class)]
final class RemoveProjectTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private ProjectFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer')->idleAgent('Reader');
        $this->folder = $this->journal->readyFolder('orchard', 'Orchard');
    }

    public function test_a_removed_project_keeps_its_record_and_ends_every_grant(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $projectId = $this->folder->project_id;
        $this->journal->asOwner(new EditProjectGrantCommand($projectId, $reader->id, ProjectAccessSetting::ReadOnly));
        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($reader->id, $projectId, 'request-1'));
        $operation = $this->folder->refresh()->operation_id;

        $this->journal->asOwner(new RemoveProjectCommand($projectId));
        $this->folder->refresh()->verify($operation, 1, 'identity-orchard', null, null);

        $this->assertSame(ProjectFolderStatus::Removed, $this->folder->refresh()->status);
        $this->assertNull($reader->refresh()->project_id);
        $this->assertSame([], AgentProjectGrant::findOfProject($projectId));
        $this->assertTrue(Project::query()->whereKey($projectId)->exists());
    }

    public function test_an_agent_working_in_the_project_refuses_its_removal(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->pushState('Writer', $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            $this->folder->project_id,
            '/projects/orchard',
            ProjectAccess::ReadOnly,
            0,
        )));

        $this->expectException(ProjectInUse::class);

        $this->journal->asOwner(new RemoveProjectCommand($this->folder->project_id));
    }
}
