<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use App\Http\Enums\StateTone;
use App\Http\Live\LiveGroup;
use Closure;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\ProjectPlaceData;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Http\Dialogs\CloneRepositoryDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProjectShowPage::class)]
final class ProjectShowPageProjectSectionsTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use SeedsDockerWriters;
    use SeedsTransfers;

    public function test_a_project_in_a_folder_of_this_server_shows_its_place_and_can_be_moved_backed_up_unlinked_and_deleted(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('detail.component.path', 'components/reader/ProjectReader')
            ->where('sections.state.label', __('projects.page.state.ready'))
            ->where('sections.notices', [])
            ->where('sections.ways', [])
            ->where('sections.files.action.label', __('projects.actions.check_files'))
            ->has('sections.files.places', 1)
            ->where('sections.files.places.0.location', '/projects/atlas')
            ->where('sections.files.places.0.actions.0.label', __('projects.actions.move'))
            ->where('sections.backups.action.label', __('projects.actions.back_up'))
            ->where('sections.backups.text', __('projects.page.backups.none'))
            ->where('sections.agents.text', __('projects.page.agents.none'))
            ->missing('sections.chats')
            ->where('sections.removal.rows.0.actions.0.confirm', __('projects.actions.unlink_question'))
            ->where(
                'sections.removal.rows.1.actions.0.dialog.key',
                DialogReferenceData::to(DeleteProjectDialog::class)->key,
            )
            ->where('sections.removal.rows.1.line', __('projects.page.removal.folder_stays')));
    }

    #[TestWith([ProjectStorageStatus::NotChecked, StateTone::Waiting])]
    #[TestWith([ProjectStorageStatus::Missing, StateTone::Danger])]
    public function test_files_that_are_not_ready_have_one_colour_on_the_whole_page(
        ProjectStorageStatus $status,
        StateTone $tone,
    ): void {
        $this->actor();

        $project = $this->readyProject();

        $project->storages()->update(['status' => $status]);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.state.label', $status->label())
            ->where('sections.state.tone', $tone->value)
            ->where('sections.files.places.0.state.label', $status->label())
            ->where('sections.files.places.0.state.tone', $tone->value));
    }

    public function test_a_project_without_files_shows_the_ways_to_give_it_some_and_no_empty_section(): void
    {
        $this->actor();

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $this->showsSections(Project::query()->findOrFail($empty->id), fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.state.no_files'))
            ->where('sections.ways', fn (Collection $ways): bool => $ways->pluck('title')->intersect([
                __('projects.page.ways.computer'),
                __('projects.page.ways.folder'),
                __('projects.page.ways.empty'),
            ])->count() === 3)
            ->missing('sections.files')
            ->missing('sections.agents')
            ->missing('sections.docker')
            ->missing('sections.backups')
            ->where('sections.removal.rows.0.line', __('projects.page.removal.nothing_lost')));
    }

    public function test_a_project_only_on_a_computer_is_not_ready_while_that_is_not_connected(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.state.computer_offline'))
            ->where('sections.hasWatchedComputer', true)
            ->where('sections.notices.0.tone', StateTone::Warn->value)
            ->where('sections.notices.0.text', __('projects.page.notices.agents_wait'))
            ->where('sections.files.places.0.state.label', __('projects.page.places.not_connected'))
            ->where('sections.files.places.0.moves.line', __('projects.page.places.never_sent'))
            ->where('sections.files.places.0.moves.actions', fn (Collection $moves): bool => $moves->pluck(
                'label',
            )->all() === [__('projects.send_files_dialog.open')])
            ->where('sections.files.places.0.actions', fn (Collection $actions): bool => $actions->pluck(
                'label',
            )->all() === [
                __('projects.actions.keep_files'),
                __('projects.actions.stop_agents'),
            ])
            ->where('sections.files.places.1.isEmpty', true)
            ->where('sections.agents.rows.0.text', $agent->name())
            ->where('sections.removal.rows.0.actions.0.label', __('projects.actions.unlink_folder')));

        $this->app->make(FolderWorkQueue::class)->take(ProjectLink::digestOf($this->agentsKeyOf($project)));

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.state.label', __('projects.page.state.ready'))
            ->where('sections.notices', [])
            ->where('sections.files.places.0.state.label', __('projects.page.places.connected')));
    }

    public function test_a_linked_project_with_a_repository_can_be_cloned_until_that_goes_on(): void
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);
        $this->agentsDocker();

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.files.places.1.key', ProjectPlaceData::SERVER)
            ->where('sections.files.places.1.isEmpty', true)
            ->where('sections.files.places.1.note', __('projects.page.places.no_server_files_clone'))
            ->where('sections.files.places.1.actions.0.label', __('projects.actions.clone'))
            ->where(
                'sections.files.places.1.actions.0.dialog.key',
                DialogReferenceData::to(CloneRepositoryDialog::class)->key,
            ));

        Queue::fake([PrepareProjectRepository::class]);

        $data = CloneProjectRepositoryData::new('main');
        $this->dispatch(new CloneProjectRepositoryCommand($project->id, $data));

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.files.places.1.state.label', __('projects.page.places.cloning'))
            ->where('sections.files.places.1.actions', []));
    }

    public function test_a_linked_project_with_files_here_says_how_many_files_were_sent_and_when(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $list = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

        $this->linkProject($project);

        $transfer = $this->previewedTransferOf($project, $list, $list);

        Project::query()->findOrFail($project->id)->getTransfer($transfer->id)
            ->forceFill(['status' => ProjectTransferStatus::Completed])
            ->save();

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.files.places.0.moves.line', str_contains(?, '1 file'))
            ->has('sections.files.places.0.moves.actions', 2)
            ->where('sections.moments.0.text', trans_choice('projects.page.moments.sent', 1))
            ->where('sections.moments.1.text', __('projects.page.moments.added')));
    }

    public function test_a_folder_that_waits_for_access_shows_the_line_to_run_and_its_request_can_be_cancelled(): void
    {
        $this->actor();

        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));
        $project = Project::query()->findOrFail($empty->id);

        $this->waitingFolder($project, '/projects/borealis');

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.notices', fn (Collection $notices): bool => $notices->contains(
                static fn (array $notice): bool => isset($notice['command'])
                    && $notice['actions'][0]['label'] === __('projects.actions.cancel_access'),
            )));
    }

    public function test_a_missing_folder_says_so_at_the_top_and_at_its_place_and_can_be_connected_again(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $project->getFolderStorage()->forceFill(['status' => ProjectStorageStatus::Missing])->save();

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.state.tone', StateTone::Danger->value)
            ->where('sections.state.label', ProjectStorageStatus::Missing->label())
            ->where('sections.notices.0.actions.0.label', __('projects.actions.reconnect'))
            ->where('sections.files.places.0.state.tone', StateTone::Danger->value)
            ->missing('sections.docker')
            ->missing('sections.backups'));
    }

    public function test_a_copy_can_be_deleted_and_a_backup_being_made_shows_beside_the_last_one(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $copy = $this->readyCopy($project, $this->agentsDocker());

        $this->writtenBackup($project, $this->fakeSecrets());

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.files.rows', fn (Collection $rows): bool => $rows->contains(
                static fn (array $row): bool => $row['key'] === $copy->id
                    && $row['actions'][0]['dialog']['key'] === DialogReferenceData::to(DeleteStorageDialog::class)->key,
            ))
            ->where('sections.backups.rows.0.text', __('projects.reader.backup_running'))
            ->where('sections.backups.rows.1.actions.0.label', __('projects.actions.restore')));
    }

    public function test_the_copy_of_a_subagent_stands_with_the_name_of_that_subagent(): void
    {
        $owner = $this->actor();
        $project = $this->readyProject();
        $copy = $this->readyCopy($project, $this->agentsDocker(), FolderMode::Worktree);
        $line = implode(' · ', [ProjectStorageStatus::Ready->label(), $owner->name()]);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.files.rows', fn (Collection $rows): bool => $rows->contains(
                static fn (array $row): bool => $row['key'] === $copy->id && $row['line'] === $line,
            )));
    }

    public function test_docker_shows_each_folder_a_refused_one_with_what_to_do_and_none_once_it_is_off(): void
    {
        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);

        $agent = $this->dockerWriter();
        $project = Project::query()->findOrFail($this->checkoutOf($agent)->project_id);

        $this->startAgent($agent);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.docker.switch.isOn', true)
            ->where('sections.docker.switch.action.label', __('projects.actions.turn_off_docker'))
            ->where('sections.docker.rows.0.state.label', __('projects.docker.running')));

        $this->dockerStores()->update(['status' => ProjectDockerStatus::Refused]);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.docker.rows.0.state.tone', StateTone::Warn->value)
            ->where('sections.docker.rows.0.line', __('projects.docker.refused')));

        $this->dispatch(new ChangeProjectDockerCommand(
            $project->id,
            ChangeProjectDockerData::new(DockerAction::Disable),
        ));

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->where('sections.docker.switch.isOn', false)
            ->where('sections.docker.text', __('projects.page.docker.off_line'))
            ->where('sections.docker.rows', []));
    }

    public function test_the_chats_are_those_the_viewer_has_with_the_agents_of_the_project(): void
    {
        $viewer = $this->actor();
        $project = $this->projectWithFolderAgents($viewer);
        $agent = $this->newActor();
        $stranger = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $inboxes = $this->app->make(InboxesApi::class);
        $chat = $inboxes->create('Bike shop', $viewer, $agent);

        $inboxes->create('Something else', $viewer, $stranger);
        $inboxes->create('Without the viewer', $agent, $stranger);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->has('sections.chats.rows', 1)
            ->where('sections.chats.rows.0.text', 'Bike shop')
            ->where('sections.chats.rows.0.note', $agent->name())
            ->where('sections.chats.rows.0.href', route('chats.show', $chat->id)));
    }

    public function test_the_page_works_out_once_who_works_in_the_project(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->asActor($this->newActor(), fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $queries = $this->queriesOf(fn () => $this->get("/projects/{$project->id}")->assertOk());

        $this->assertCount(1, self::readsOf($queries, 'storage_locks'));
    }

    public function test_the_page_follows_the_chats_of_the_agents_of_the_project_and_no_others(): void
    {
        $viewer = $this->actor();
        $project = $this->projectWithFolderAgents($viewer);
        $agent = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $inboxes = $this->app->make(InboxesApi::class);
        $chat = $inboxes->create('Bike shop', $viewer, $agent);
        $other = $inboxes->create('Something else', $viewer, $this->newActor());

        $page = $this->get("/projects/{$project->id}")->viewData('page');
        $events = $page['liveProps']['sections']['listeners'][0]['events'];

        $this->assertContains(".InboxEvent@inbox:{$chat->id}", $events);
        $this->assertContains(".InboxMembershipEvent@actor:{$agent->actorId()}", $events);
        $this->assertContains(
            "InboxMembershipEvent@actor:{$agent->actorId()}",
            LiveGroup::broadcastNamesOf(new InboxMemberAdded($chat->id, $agent->actorId())),
        );
        $this->assertNotContains(".InboxEvent@inbox:{$other->id}", $events);
        $this->assertNotContains('.InboxEvent', $events);
        $this->assertContains('.ProjectEvent', $events);
    }

    public function test_the_presence_of_the_machine_is_read_without_the_sections(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->get("/projects/{$project->id}")->assertInertia(function (AssertableInertia $page): void {
            $page->where('isMachineOnline', false);

            $queries = $this->queriesOf(fn () => $page->reloadOnly(
                'isMachineOnline',
                fn (AssertableInertia $reload) => $reload->where('isMachineOnline', false)->missing('sections'),
            ));

            foreach (['project_storage', 'project_backups', 'project_docker_stores', 'storage_locks'] as $table) {
                $this->assertSame([], self::readsOf($queries, $table));
            }
        });

        $this->app->make(FolderWorkQueue::class)->take(ProjectLink::digestOf($this->agentsKeyOf($project)));

        $this->get("/projects/{$project->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('isMachineOnline', true));
    }

    /**
     * The queries the work runs.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function queriesOf(Closure $work): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $work();

        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }

    /**
     * Those of the queries that name the table.
     *
     * @param  list<string>  $queries
     * @param  string  $table
     * @return list<string>
     */
    private static function readsOf(array $queries, string $table): array
    {
        $reads = array_filter($queries, static fn (string $query): bool => str_contains($query, "\"{$table}\""));

        return array_values($reads);
    }

    /**
     * Opens the page of the project and checks its sections.
     *
     * @param  Project  $project
     * @param  callable(AssertableInertia): AssertableInertia  $check
     */
    private function showsSections(Project $project, callable $check): void
    {
        $this->get("/projects/{$project->id}")->assertInertia($check);
    }
}
