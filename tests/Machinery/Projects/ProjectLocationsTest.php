<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Agents\Enums\ExecutionModeType;
use App\Exceptions\StartRefused;
use App\Hosts\ArrangementSetting;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Projects\Environment;
use App\Models\Projects\Host;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectBinding;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\FinishProjectImport\FinishProjectImportCommand;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Enums\ArrangementType;
use App\Projects\Enums\LocationRefusal;
use App\Projects\Enums\ProjectCloneResult;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\ProjectDirectory;
use App\Projects\Values\BindingFolder;
use App\Projects\Values\ProjectWorkspace;
use App\Sessions\Values\FrozenWorkspace;
use App\Support\ActorReference;
use App\Values\BindingDocker;
use App\Values\PresenceReport;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjects;
use Tests\TestCase;

/**
 * A new agent starts from one paged list of the installation and its linked folders, checked again at the start
 * (stories 'Distinguish duplicate labels', 'Find a later project', 'Stale project selection', 'Respect project scope',
 * 'Select the owning machine').
 */
#[TestsMachinery(ProjectDirectory::class)]
final class ProjectLocationsTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * @var list<string>
     */
    private array $projects = [];

    protected function setUp(): void
    {
        parent::setUp();

        TestProjects::local();
        $this->journal->owner()->inAllProjects();
    }

    public function test_duplicate_labels_are_told_apart_by_machine_and_environment_in_a_stable_order(): void
    {
        $this->readyBinding('Shop', 'Work laptop');
        $this->readyBinding('Shop', 'Owner laptop', 'Shop staging');

        $this->assertSame(
            [
                ['Journal', 'Main', ProjectDirectory::INSTALLATION_MACHINE],
                ['Shop', 'Shop staging', 'Owner laptop'],
                ['Shop', 'Shop work', 'Work laptop'],
            ],
            array_map(
                fn (ProjectLocationData $location) => [$location->label, $location->environment, $location->machine],
                $this->directory()->locations('', null)->locations,
            ),
        );
    }

    public function test_a_later_project_is_found_on_the_next_page_and_by_search(): void
    {
        foreach (range(1, 7) as $number) {
            $this->readyBinding("Project {$number}", 'Owner laptop');
        }

        $first = $this->directory()->locations('', null);
        $second = $this->directory()->locations('', $first->nextCursor);

        $this->assertSame(
            [
                ['Journal', 'Project 1', 'Project 2', 'Project 3', 'Project 4', 'Project 5'],
                ['Project 6', 'Project 7'],
                null,
                ['Project 7'],
                ['Journal'],
            ],
            [
                $this->labelsOf($first->locations),
                $this->labelsOf($second->locations),
                $second->nextCursor,
                $this->labelsOf($this->directory()->locations('project 7', null)->locations),
                $this->labelsOf($this->directory()->locations('this journal', null)->locations),
            ],
        );
    }

    public function test_a_folder_not_ready_is_listed_with_its_reason_and_no_worktree(): void
    {
        $this->bindingOf('Shop', 'Owner laptop', 'Shop work');

        $folder = $this->directory()->locations('shop', null)->locations[0];

        $this->assertSame(
            [false, LocationRefusal::FolderPending->text(), false, [WorkspaceMode::Direct]],
            [$folder->isReady, $folder->refusal, $folder->hasWorktree, $folder->modes],
        );
    }

    public function test_a_project_not_selected_is_absent_and_cannot_be_started_in(): void
    {
        $other = $this->readyBinding('Other', 'Owner laptop');
        $this->readyBinding('Shop', 'Owner laptop');
        $this->journal->selectProject('Shop');

        $this->assertSame(['Shop'], $this->labelsOf($this->directory()->locations('', null)->locations));
        $this->assertRefusedWith(
            LocationRefusal::Unavailable,
            fn () => $this->directory()->workspaceFor($other->id, ProjectSourceType::Binding, WorkspaceMode::Direct),
        );
    }

    public function test_the_owner_can_find_a_ready_import_from_another_project(): void
    {
        $this->readyBinding('Shop', 'Owner laptop');
        $host = $this->journal->enrolledHost();
        $import = ProjectImport::create(
            ActorReference::forUser($this->journal->ownerUser()->id),
            'picker-import',
            'https://github.com/acme/catalog.git',
            $host->hostId,
        );
        $this->journal->asSystem(new FinishProjectImportCommand($import->id, 1, ProjectCloneResult::Published));
        $this->journal->selectProject('Shop');

        $this->assertSame([], $this->directory()->locations('catalog', null)->locations);
        $location = $this->directory()->ownerLocations('catalog', null)->locations[0];
        $this->assertSame($import->id, $location->sourceId);
        $this->assertSame(ProjectSourceType::Import, $location->sourceType);
        $this->assertSame([WorkspaceMode::Direct], $location->modes);
        $this->assertSame(LocationRefusal::WorktreeUnproved->text(), $location->worktreeRefusal);

        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $host->hostId,
            HostInventoryPayload::from([
                'protocol' => 1,
                'release' => '6.0.0',
                'capabilities' => [Host::WRITABLE_WORKTREE_CAPABILITY],
                'processes' => [],
            ]),
        ));

        $proved = $this->directory()->ownerLocations('catalog', null)->locations[0];
        $this->assertSame([WorkspaceMode::cases(), null], [$proved->modes, $proved->worktreeRefusal]);
    }

    public function test_a_start_names_its_folder_exactly_and_the_installation_by_its_environment(): void
    {
        $this->readyBinding('Shop', 'Work laptop');
        $chosen = $this->readyBinding('Shop', 'Owner laptop', 'Shop staging');
        $main = Environment::findDefaultOf(TestProjects::local()->id);

        $this->assertEquals(
            [
                new ProjectWorkspace(
                    $chosen->project_id,
                    $chosen->environment_id,
                    ProjectSourceType::Binding,
                    $chosen->id,
                    WorkspaceMode::Direct,
                ),
                $main->installation_workspace,
            ],
            [
                $this->directory()->workspaceFor($chosen->id, ProjectSourceType::Binding, WorkspaceMode::Direct),
                $this->directory()->workspaceFor($main->id, ProjectSourceType::Installation, WorkspaceMode::Direct),
            ],
        );
    }

    public function test_a_revoked_offline_or_unproved_worktree_start_is_refused(): void
    {
        $revoked = $this->readyBinding('Shop', 'Owner laptop');
        $revoked->revoke();
        $offline = $this->readyBinding('Shop', 'Work laptop');
        $this->travel(ProjectBinding::PRESENCE_SECONDS + 1)->seconds();
        $ready = $this->readyBinding('Shop', 'Home laptop');

        $this->assertRefusedWith(
            LocationRefusal::Unavailable,
            fn () => $this->directory()->workspaceFor($revoked->id, ProjectSourceType::Binding, WorkspaceMode::Direct),
        );
        $this->assertRefusedWith(
            LocationRefusal::MachineOffline,
            fn () => $this->directory()->workspaceFor($offline->id, ProjectSourceType::Binding, WorkspaceMode::Direct),
        );
        $this->assertRefusedWith(
            LocationRefusal::GitUnproved,
            fn () => $this->directory()->workspaceFor($ready->id, ProjectSourceType::Binding, WorkspaceMode::Worktree),
        );
        $this->assertRefusedWith(
            LocationRefusal::Unavailable,
            fn () => $this->directory()->workspaceFor($ready->id, ProjectSourceType::Import, WorkspaceMode::Direct),
        );
    }

    public function test_the_journals_own_clone_offers_a_worktree_once_a_host_proved_it_keeps_an_agent_to_one(): void
    {
        $this->journal->arrangeContainedJournal()->enrollContainedHost('Server', []);
        $this->app->make(Repository::class)
            ->set('journal.agents.workspaces', '{"main":{"folder":"main","git_repository":true}}');
        $this->app->forgetInstance(ArrangementSetting::class);
        $main = Environment::findDefaultOf(TestProjects::local()->id);
        $worktree = fn () => $this->directory()->workspaceFor(
            $main->id,
            ProjectSourceType::Installation,
            WorkspaceMode::Worktree,
        );

        $this->assertRefusedWith(LocationRefusal::WorktreeUnproved, $worktree);

        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $this->journal->hostCalled('Server')->hostId,
            HostInventoryPayload::from([
                'protocol' => 1,
                'release' => '6.0.0',
                'capabilities' => [Host::WRITABLE_WORKTREE_CAPABILITY],
                'processes' => [],
            ]),
        ));

        $this->assertSame(WorkspaceMode::Worktree, $worktree()->mode);
    }

    public function test_a_folder_kept_to_its_terminal_refuses_a_contained_start_saying_so(): void
    {
        $terminalOnly = $this->readyBinding('Shop', 'Owner laptop');
        $workspace = FrozenWorkspace::ofWorkspace(
            $this->directory()->workspaceFor($terminalOnly->id, ProjectSourceType::Binding, WorkspaceMode::Direct),
            'agent-1',
        );

        $this->assertThrows(
            fn () => ProjectBinding::findServingStart($workspace, ExecutionModeType::RequiredContainer),
            StartRefused::class,
            StartRefused::containersNotServed(Project::findForId($terminalOnly->project_id)->label)->getMessage(),
        );
    }

    public function test_a_folder_runs_contained_starts_only_while_its_relay_reports_a_probed_docker(): void
    {
        $terminalOnly = $this->readyBinding('Shop', 'Owner laptop');
        $withDocker = $this->bindingOf('Shop', 'Work laptop', 'Shop work');
        $withDocker->recordPresence(new PresenceReport(
            'boot-1',
            1,
            '1.0.0',
            true,
            false,
            0,
            true,
            new BindingDocker('daemon-1', 1, [BindingDocker::CONTAINER_RUNTIME]),
        ));
        $now = CarbonImmutable::now();
        $containerRefusals = array_map(
            fn (ProjectLocationData $location) => [$location->machine, $location->containerRefusal],
            $this->directory()->locations('shop', null)->locations,
        );

        $this->assertSame(
            [
                [['Owner laptop', LocationRefusal::TerminalOnly->text()], ['Work laptop', null]],
                false,
                true,
                false,
            ],
            [
                $containerRefusals,
                $terminalOnly->runsContainersAt($now),
                $withDocker->servesPlacementAt(ExecutionModeType::RequiredContainer, $now),
                $withDocker->runsContainersAt($now->addSeconds(ProjectBinding::PRESENCE_SECONDS + 1)),
            ],
        );
    }

    /**
     * @param  list<ProjectLocationData>  $locations
     * @return list<string>
     */
    private function labelsOf(array $locations): array
    {
        return array_map(fn (ProjectLocationData $location) => $location->label, $locations);
    }

    private function assertRefusedWith(LocationRefusal $reason, Closure $start): void
    {
        $this->journal->assertRefused(
            ProjectLocationRefused::class,
            $start,
            fn (ProjectLocationRefused $refusal) => $this->assertSame(
                [$reason, $reason->text()],
                [$refusal->reason, $refusal->getMessage()],
            ),
        );
    }

    private function readyBinding(string $project, string $machine, string|null $environment = null): ProjectBinding
    {
        $binding = $this->bindingOf($project, $machine, $environment ?? "{$project} work");
        $binding->recordPresence(new PresenceReport('boot-1', 1, '1.0.0', true, false, 0, true));

        return $binding;
    }

    private function bindingOf(string $project, string $machine, string $environment): ProjectBinding
    {
        if (! in_array($project, $this->projects, true)) {
            $this->journal->project($project);
            $this->projects[] = $project;
        }

        $home = $this->journal->projectCalled($project);
        $relay = Host::create($machine, 'secret-'.bin2hex(random_bytes(4)), [], ArrangementType::Local);
        $folderEnvironment = Environment::query()->inProject($home->id)->where('label', $environment)->first()
            ?? Environment::create($home, $environment);
        $main = "{$project} main ".bin2hex(random_bytes(3));

        return ProjectBinding::create(
            $relay,
            $home,
            $folderEnvironment,
            $this->journal->idleAgent($main, 'agent', $project)->agentCalled($main),
            new BindingFolder(
                'root-'.bin2hex(random_bytes(4)),
                '/Users/owner/'.strtolower($project),
                $machine,
                bin2hex(random_bytes(8)),
            ),
        );
    }

    /** The directory as the current scope builds it: a command run in between gives the scope a new project selection. */
    private function directory(): ProjectDirectory
    {
        return $this->app->make(ProjectDirectory::class);
    }
}
