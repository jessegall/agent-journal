<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\ProjectInUse;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\ProjectState;
use App\Deprecated\States\StartPayloads\ProjectStart;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The owner removes an exported project: its folder is removed with its record kept, every agent in it leaves, every
 * grant ends, a late answer of its preparation changes nothing, and an agent working in it refuses the removal.
 */
#[TestsCommand(RemoveProjectCommand::class)]
final class RemoveProjectTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private ProjectFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer')->idleAgent('Reader');
        $this->folder = $this->journal->readyFolder('orchard', 'Orchard');
    }

    public function test_a_removed_project_keeps_its_record_and_moves_its_agents_to_scratch(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $projectId = $this->folder->project_id;
        $this->journal->asOwner(new GiveProjectToAgentCommand($projectId, $reader->id, WorkspaceMode::Direct));
        $operation = $this->folder->refresh()->operation_id;

        $this->journal->asOwner(new RemoveProjectCommand($projectId));
        $this->folder->refresh()->verify($operation, 1, 'identity-orchard', null, null);

        $this->assertSame(ProjectFolderStatus::Removed, $this->folder->refresh()->status);
        $this->assertNull($reader->refresh()->project_id);
        $this->assertSame([], array_values(AgentResolver::one($reader->id)->resolve()->projectRecords->all()));
        $this->assertTrue(Project::query()->whereKey($projectId)->exists());
    }

    public function test_an_agent_working_in_the_project_refuses_its_removal(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $state = $this->app->make(StateBuilder::class)->makeAs(ProjectState::class, new ProjectStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            $this->folder->project_id,
            '/projects/orchard',
            0,
        ));
        $this->journal->pushState('Writer', $state);

        $this->expectException(ProjectInUse::class);

        $this->journal->asOwner(new RemoveProjectCommand($this->folder->project_id));
    }

    public function test_a_project_linked_from_another_machine_is_disconnected_and_leaves_the_list(): void
    {
        $linked = $this->journal->linkedFolder('/Users/lee/tunler', 'lees-mac');

        $this->journal->asOwner(new RemoveProjectCommand($linked->project_id));

        $this->assertNotNull($linked->refresh()->removed_at);
        $listed = array_map(fn (Project $project) => $project->id, Project::query()->withoutRemovedFolder()->inLabelOrder()->get()->all());
        $this->assertNotContains($linked->project_id, $listed);
    }
}
