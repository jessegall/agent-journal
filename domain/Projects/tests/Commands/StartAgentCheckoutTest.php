<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\StartAgentCheckout\StartAgentCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\StartAgentCheckoutData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Events\ProjectCheckoutAssigned;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\WorktreeLayout;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartAgentCheckoutCommand::class)]
final class StartAgentCheckoutTest extends EngineTestCase
{
    use PreparesCheckouts;
    use SeedsInbox;
    use SeedsLinks;
    use SeedsNativeHosts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([PrepareProjectCheckout::class]);
    }

    public function test_a_child_that_only_reads_shares_the_checkout_its_parent_s_run_mounted(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);
        $preparedBefore = Bus::dispatched(PrepareProjectCheckout::class)->count();

        $this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Direct);

        $this->assertDatabaseHas('project_checkouts', [
            'actor_id' => $child->actorId(),
            'role' => CheckoutRole::Reader->value,
            'shared_from_id' => $checkout->id,
            'storage_id' => $checkout->storage_id,
            'assignment_inbox_id' => $inboxId,
        ]);

        Bus::assertDispatchedTimes(PrepareProjectCheckout::class, $preparedBefore);
    }

    public function test_a_child_on_a_worktree_gets_its_own_copy_linked_to_its_assignment(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $this->recordEvents();

        $this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Worktree);

        $this->assertDatabaseHas('project_checkouts', [
            'actor_id' => $child->actorId(),
            'project_id' => $checkout->project_id,
            'mode' => FolderMode::Worktree->value,
            'role' => CheckoutRole::Ordinary->value,
            'status' => ProjectCheckoutStatus::Preparing->value,
            'assignment_inbox_id' => $inboxId,
        ]);

        $this->assertDatabaseMissing('project_checkouts', ['shared_from_id' => $checkout->id]);
        $this->assertRaisedTimes(ProjectCheckoutAssigned::class, 1);
        Bus::assertDispatched(PrepareProjectCheckout::class);
    }

    public function test_a_worktree_starts_from_the_parent_s_own_copy_and_commit(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$host, $parent] = $this->hostWithCopy($project, $docker, FolderMode::SeparateCopy);

        $copy = $this->worktreeOf($host, $docker);

        $this->assertSame($parent->storage_id, $copy->source_id);
        $this->assertSame(self::COMMIT, $copy->start_commit->get());

        $this->app->call(new PrepareProjectCheckout($project->id, $copy->operation_id)->handle(...));

        $added = collect($docker->startedContainers)
            ->first(
                static fn (
                    ContainerStart $start,
                ): bool => $start->environment->valueOf('MODE')->getOrElse(null) === 'worktree',
            );

        $common = collect($added->mounts)
            ->first(static fn (Mount $mount): bool => $mount->target === WorktreeLayout::COMMON_FOLDER);

        $this->assertSame(self::COMMIT, $added->environment->valueOf('BASE')->get());
        $this->assertSame($parent->storage->location, $common->source->get());
    }

    public function test_a_worktree_of_a_worktree_shares_the_same_repository(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$host, $parent] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $this->assertSame($parent->source_id, $this->worktreeOf($host, $docker)->source_id);
    }

    public function test_a_parent_whose_folder_was_replaced_since_its_run_started_is_refused(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $this->dispatch(
            new UpdateProjectCommand($checkout->project_id, UpdateProjectData::new(folder: '/projects/moved')),
        );

        $this->recordReady($checkout->storage()->firstOrFail());

        $this->expectExceptionObject(ProjectRefused::noCheckout());

        $this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Direct);
    }

    public function test_a_worktree_of_a_parent_without_a_commit_in_a_kept_repository_is_left_to_its_job(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->clonedProject();
        [$host] = $this->hostWithCopy($project, $docker, FolderMode::ProjectFolder);
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();

        $docker->output = "commit \nbranch \n";

        $this->createCheckout($runId, $child, $this->assignmentInbox($child), WorkspaceMode::Worktree);

        $copy = ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();

        $this->assertTrue($copy->start_commit->isEmpty());
        $this->assertSame(ProjectCheckoutStatus::Preparing, $copy->status);
    }

    public function test_a_parent_without_a_commit_in_a_folder_of_the_user_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$host] = $this->hostWithCopy($project, $docker, FolderMode::ProjectFolder);
        $runId = $this->mountedRunOf($host, 'claude');
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $docker->output = "commit \nbranch \n";

        $this->expectExceptionObject(ProjectRefused::emptyRepository());

        $this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Worktree);
    }

    public function test_a_child_of_a_terminal_gets_its_own_copy_of_the_project_of_the_chat(): void
    {
        $user = $this->actor();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        $project = $this->readyProject();
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);
        $this->createCheckout($this->terminalRunOn($user, $project), $child, $inboxId, WorkspaceMode::Worktree);

        $copy = ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();

        $this->assertSame($project->id, $copy->project_id);
        $this->assertSame(FolderMode::Worktree, $copy->mode);
        $this->assertTrue($copy->start_commit->isEmpty());
        $this->assertDatabaseMissing('project_checkouts', ['actor_id' => $user->actorId()]);
    }

    public function test_children_of_a_terminal_that_only_read_share_the_project_s_own_folder_without_a_copy(): void
    {
        $user = $this->actor();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        $project = $this->readyProject();
        $runId = $this->terminalRunOn($user, $project);
        $storages = $project->storages()->count();

        foreach ([$this->childActor(), $this->childActor()] as $child) {
            $this->createCheckout($runId, $child, $this->assignmentInbox($child), WorkspaceMode::Direct);

            $folder = ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();

            $this->assertSame(FolderMode::ProjectFolder, $folder->mode);
            $this->assertTrue($folder->isReadOnly());
            $this->assertSame($project->checkoutSource()->id, $folder->storage_id);
        }

        $this->assertSame($storages, $project->storages()->count());
    }

    public function test_children_that_only_read_share_one_set_of_git_settings_so_only_the_first_needs_containers(): void
    {
        $user = $this->actor();
        $docker = $this->agentsDocker();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        $project = $this->clonedProject();
        $runId = $this->terminalRunOn($user, $project);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\nsettings-ready\n";

        $before = count($docker->startedContainers);
        $folders = [];

        foreach ([$this->childActor(), $this->childActor()] as $child) {
            $this->createCheckout($runId, $child, $this->assignmentInbox($child), WorkspaceMode::Direct);

            $folders[] = ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();
        }

        foreach ($folders as $folder) {
            $this->runJob($project, $folder);
        }

        $started = array_slice($docker->startedContainers, $before);

        $this->assertSame(['read', 'fetch', 'forward', 'settings'], self::modesOf($started));

        foreach ($folders as $folder) {
            $prepared = $folder->fresh();

            $this->assertSame($folder->storage_id, $prepared->settingsId());
            $this->assertTrue($prepared->has_git_settings);
            $this->assertSame(ProjectCheckoutStatus::Ready, $prepared->status);
        }
    }

    public function test_children_that_start_together_need_one_container_each_for_a_copy_and_none_to_read(): void
    {
        $user = $this->actor();
        $docker = $this->agentsDocker();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        $project = $this->clonedProject();
        $runId = $this->terminalRunOn($user, $project);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\nsettings-ready\n";

        $readers = $this->startedTogether($project, $runId, WorkspaceMode::Direct);
        $docker->output = "missing\n";
        $before = count($docker->startedContainers);

        $this->readInstructionsOf($readers);

        $this->assertCount($before + 1, $docker->startedContainers);

        $docker->output = 'commit '.self::COMMIT."\nbranch journal/copy\nsettings-ready\n";
        $before = count($docker->startedContainers);

        $builders = $this->startedTogether($project, $runId, WorkspaceMode::Worktree);
        $started = array_slice($docker->startedContainers, $before);

        $this->assertSame(['read', 'fetch', 'newest', 'worktree', 'worktree', 'worktree'], self::modesOf($started));

        $docker->output = "missing\n";
        $before = count($docker->startedContainers);

        $this->readInstructionsOf($builders);

        $this->assertCount($before + 1, $docker->startedContainers);
    }

    /**
     * Three child agents of the run that got their folder at the same moment.
     *
     * @param  Project  $project
     * @param  string  $runId
     * @param  WorkspaceMode  $mode
     * @return list<Actor>
     */
    private function startedTogether(Project $project, string $runId, WorkspaceMode $mode): array
    {
        $children = [$this->childActor(), $this->childActor(), $this->childActor()];

        foreach ($children as $child) {
            $this->createCheckout($runId, $child, $this->assignmentInbox($child), $mode);
        }

        foreach ($children as $child) {
            $this->runJob($project, ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail());
        }

        return $children;
    }

    /**
     * Has each of the agents read the instructions in its folder, as at its start.
     *
     * @param  list<Actor>  $agents
     */
    private function readInstructionsOf(array $agents): void
    {
        foreach ($agents as $agent) {
            $this->app->make(CheckoutFileReader::class)->read($agent, 'CLAUDE.md');
        }
    }

    public function test_a_terminal_hears_who_can_share_a_folder_agents_cannot_reach(): void
    {
        $user = $this->actor();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));
        $project = Project::query()->findOrFail($created->id);
        $child = $this->childActor();
        $runId = $this->terminalRunOn($user, $project);

        $refusal = ProjectRefused::folderNotShared($project);

        $this->assertStringContainsString(route('projects.show', $project->id), $refusal->getMessage());
        $this->expectExceptionObject($refusal);

        $this->createCheckout($runId, $child, $this->assignmentInbox($child), WorkspaceMode::Direct);
    }

    public function test_a_terminal_is_told_the_button_that_clones_the_repository_and_then_works_in_the_clone(): void
    {
        $user = $this->actor();

        $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Mentioned')));

        [$project, $code] = $this->waitingProjectWithoutFolder($user);

        $this->sendReport($project, $code);

        $button = ProjectRefused::folderNotShared($project->fresh())->getMessage();

        $this->assertStringContainsString(__('projects.actions.clone'), $button);
        $this->assertStringContainsString(route('projects.show', $project->id), $button);

        $docker = $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $data = CloneProjectRepositoryData::new('version-6');
        $this->dispatch(new CloneProjectRepositoryCommand($project->id, $data));

        $wait = __('projects.refused.repository_cloning', ['project' => $project->fresh()->name]);
        $this->assertSame($wait, ProjectRefused::folderNotShared($project->fresh())->getMessage());

        $operation = $project->allOperations()->sole();
        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectRepository($project->id, $operation->id));

        $this->printCommit($docker, self::COMMIT);

        $child = $this->childActor();
        $runId = $this->terminalRunOn($user, $project->fresh());
        $this->createCheckout($runId, $child, $this->assignmentInbox($child), WorkspaceMode::Worktree);

        $copy = ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();

        $this->assertSame($operation->storage_id, $copy->source_id);
        $this->assertSame(FolderMode::Worktree, $copy->mode);
        $this->assertContains('newest', array_map(
            static fn (ContainerStart $start): string => $start->environment->valueOf('MODE')->getOrElse('none'),
            $docker->startedContainers,
        ));
    }

    /**
     * A run in a terminal of the actor, in a chat that is linked to the project.
     */
    private function terminalRunOn(Actor $actor, Project $project): string
    {
        $chat = $this->openInbox('Talk', [$actor]);
        $inbox = RecordReference::to(Inbox::class, $chat->id);

        $this->dispatch(
            new CreateLinkCommand($inbox->toText(), RecordReference::to(Project::class, $project->id)->toText()),
        );

        $mentioned = Project::query()->where('name', 'Mentioned')->sole();

        $this->dispatch(
            new CreateLinkCommand(RecordReference::to(Project::class, $mentioned->id)->toText(), $inbox->toText()),
        );

        return $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            $chat->id,
            DriverRun::hashOf('terminal'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: new Some('/Users/ada/atlas'),
        ))->id;
    }

    public function test_a_child_of_a_run_without_a_project_only_reads_and_gets_no_folder(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->runOf($host->actorId, 'claude', new Some(WorkingFolderReader::SCRATCH_FOLDER));
        $child = $this->childActor();
        $inboxId = $this->assignmentInbox($child);

        $this->assertTrue($this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Direct)->isEmpty());

        $this->expectExceptionObject(ProjectRefused::noCheckout());

        $this->createCheckout($runId, $child, $inboxId, WorkspaceMode::Worktree);
    }

    /**
     * The worktree a new child agent gets from a run in the host's checkout, which stands on the commit.
     */
    private function worktreeOf(AgentResource $host, SeenDocker $docker): ProjectCheckout
    {
        $child = $this->childActor();

        $docker->output = $this->agentsDocker()->output;

        $this->app->instance(DockerService::class, $docker);

        $this->printCommit($docker, self::COMMIT);

        $this->createCheckout(
            $this->mountedRunOf($host, 'claude'),
            $child,
            $this->assignmentInbox($child),
            WorkspaceMode::Worktree,
        );

        return ProjectCheckout::query()->activeOf($child->actorId())->firstOrFail();
    }

    /**
     * A new actor for the child agent.
     */
    private function childActor(): Actor
    {
        return $this->newActor();
    }

    /**
     * The id of the inbox the child agent's assignment is given in.
     */
    private function assignmentInbox(Actor $child): string
    {
        return $this->openInbox('Ada', [$child])->id;
    }

    /**
     * Gives the child agent its folder from the run, in the mode it works in.
     */
    private function createCheckout(string $runId, Actor $child, string $inboxId, WorkspaceMode $mode): Option
    {
        $data = StartAgentCheckoutData::new($mode);

        return $this->dispatch(new StartAgentCheckoutCommand($runId, $child->actorId(), $inboxId, $data));
    }
}
