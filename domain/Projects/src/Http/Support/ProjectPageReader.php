<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Actions\PageActionAccess;
use App\Http\Attributes\DataResolver;
use App\Http\Data\FieldChangeData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\WayData;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Contracts\PlacedProjectPagePart;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Data\ProjectSectionData;
use Domain\Projects\Data\ProjectSwitchData;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Enums\DockerState;
use Domain\Projects\Enums\TestsRunOn;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\DockerStartNotes;
use Domain\Projects\Support\TestsChooser;
use Spatie\LaravelData\Optional;

/**
 * Reads what the page of a project shows, with the parts other domains add to it.
 */
final readonly class ProjectPageReader
{
    /**
     * What the page shows of the project itself, read at once.
     */
    private const array SHOWN_RELATIONS = [
        'link',
        'storages',
        'folderStorage',
        'readySources',
        'runningOperations',
        'lastOperation',
        'lastFill',
        'runningBackup',
        'lastBackup',
        'dockerStores',
        'recentTransfers',
        'recentCopies',
        'recentBackups',
        'recentMoves',
    ];

    public function __construct(
        private Journal $journal,
        private ActorNameReader $names,
        private ProjectPlaceReader $places,
        private ProjectNoticeReader $notices,
        private ProjectMomentReader $moments,
        private WorkingAgentReader $agents,
        private ProjectImportReader $imports,
        private PageActionAccess $access,
        private CurrentActor $current,
        private TestsChooser $testsChooser,
        private DockerStartNotes $dockerStartNotes,
    ) {}

    /**
     * The page of the project, with every domain's part in the order the domains are enabled, and only what the viewer may
     * do with it.
     */
    public function read(Project $project): ProjectPageData
    {
        $project->load(self::SHOWN_RELATIONS);

        $agents = $this->agents->agentsOf($project);
        $moments = [...$this->moments->momentsOf($project), ...ProjectMomentReader::startsOf($agents)];
        $viewer = $this->current->actor();
        $ownPage = $this->ownPageOf($project, $agents)->withMoments(...$moments);
        $page = $this->access->limit($this->imports->withImport($ownPage, $project), $viewer);

        foreach ($this->parts() as $part) {
            $page = $part->addTo($page, $project->id);
        }

        return $this->access->limit($page, $viewer);
    }

    /**
     * The broadcasts that change what the page shows of the project.
     *
     * @param  Project  $project
     * @return list<string>
     */
    public function reloadEvents(Project $project): array
    {
        $groups = $this->agents->reloadSignals();
        $placed = $this->agents->reloadEvents($project);

        foreach ($this->parts() as $part) {
            array_push($groups, ...$part->reloadSignals());

            if ($part instanceof PlacedProjectPagePart) {
                array_push($placed, ...$part->reloadEvents($project->id));
            }
        }

        $names = array_map(DataResolver::broadcastNameOf(...), $groups);

        return array_values(array_unique([...$names, ...$placed]));
    }

    /**
     * Whether no machine the project waits for is offline.
     */
    public function isMachineOnline(Project $project): bool
    {
        return $this->notices->offlineLinkOf($project)->isEmpty();
    }

    /**
     * The page with what the project itself holds, and the agents that work in it.
     *
     * @param  Project  $project
     * @param  list<WorkingAgent>  $agents
     * @return ProjectPageData
     */
    private function ownPageOf(Project $project, array $agents): ProjectPageData
    {
        $files = $this->places->filesOf($project);
        $hasFiles = $project->readySources->isNotEmpty() || $project->isLinked();
        $isWorkedIn = $hasFiles || $agents !== [];
        $hasAgentSection = $files->isDefined() || $agents !== [];
        $isEmpty = $project->storages->isEmpty() && ! $project->isLinked();

        $hasWatchedComputer = Option::fromValue($project->link)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents())
            ->isDefined();

        $facts = [];
        $ways = [];

        if ($isWorkedIn) {
            $facts = self::factsOf($project, $agents);
        }

        if ($isEmpty) {
            $ways = self::waysOf($project);
        }

        $agentSection = Option::when(
            $hasAgentSection,
            static fn (): ProjectSectionData => self::agentSectionOf($agents),
        );

        $dockerSection = Option::when($hasFiles, fn (): ProjectSectionData => $this->dockerSectionOf($project));

        $testsSection = Option::when($hasFiles, fn (): ProjectSectionData => $this->testsSectionOf($project));

        return ProjectPageData::builder()
            ->state($this->stateOf($project))
            ->facts($facts)
            ->notices($this->notices->noticesOf($project))
            ->waysTitle(__('projects.page.ways.title'))
            ->ways($ways)
            ->files($files->getOrCall(Optional::create(...)))
            ->agents($agentSection->getOrCall(Optional::create(...)))
            ->chats(Optional::create())
            ->docker($dockerSection->getOrCall(Optional::create(...)))
            ->tests($testsSection->getOrCall(Optional::create(...)))
            ->backups(self::backupSectionOf($project)->getOrCall(Optional::create(...)))
            ->momentsTitle(__('projects.page.moments.title'))
            ->factsTitle(__('projects.page.about.title'))
            ->fields($this->fieldsOf($project))
            ->removal(self::removalSectionOf($project))
            ->hasWatchedComputer($hasWatchedComputer)
            ->build();
    }

    /**
     * How the files stand that should be on this server and are not ready, else how the project itself stands.
     */
    private function stateOf(Project $project): ReaderStateData
    {
        foreach ($project->awaitedStorage() as $storage) {
            return ReaderStateData::of($storage->status->label(), $storage->status->tone());
        }

        $state = $project->stateWhile($this->isMachineOnline($project));

        return ReaderStateData::of($state->label(), $state->tone());
    }

    /**
     * How many agents work in the project, how many of them edit files, and whether Docker is on.
     *
     * @param  Project  $project
     * @param  list<WorkingAgent>  $agents
     * @return list<string>
     */
    private static function factsOf(Project $project, array $agents): array
    {
        $writing = count(array_filter($agents, static fn (WorkingAgent $agent): bool => $agent->isWriting));
        $facts = [trans_choice('projects.page.facts.agents', count($agents))];

        if ($writing > 0) {
            $facts[] = trans_choice('projects.page.facts.writing', $writing);
        }

        $facts[] = $project->is_docker_allowed
            ? __('projects.page.facts.docker_on')
            : __('projects.page.facts.docker_off');

        return $facts;
    }

    /**
     * The ways to give an empty project files.
     *
     * @param  Project  $project
     * @return list<WayData>
     */
    private static function waysOf(Project $project): array
    {
        $computer = ProjectActionsData::linkActionOf($project)->named(__('projects.page.ways.computer'));
        $folder = ProjectActionsData::connectActionOf($project)->named(__('projects.page.ways.folder'));
        $empty = ProjectActionsData::storageActionOf($project)->named(__('projects.page.ways.empty'));

        return [
            WayData::of(Icon::Laptop, $computer, __('projects.page.ways.computer_line')),
            WayData::of(Icon::Project, $folder, __('projects.page.ways.folder_line')),
            WayData::of(Icon::Add, $empty, __('projects.page.ways.empty_line')),
        ];
    }

    /**
     * The agents that work in the project, each with where, what goes on and Review; without any, how one starts.
     *
     * @param  list<WorkingAgent>  $agents
     * @return ProjectSectionData
     */
    private static function agentSectionOf(array $agents): ProjectSectionData
    {
        if ($agents === []) {
            return ProjectSectionData::from([
                'title' => __('projects.agents_reader_extension.section'),
                'text' => __('projects.page.agents.none'),
            ]);
        }

        return ProjectSectionData::from([
            'title' => __('projects.agents_reader_extension.section'),
            'count' => count($agents),
            'rows' => array_map(self::agentRowOf(...), $agents, array_keys($agents)),
        ]);
    }

    /**
     * One agent that works in the project; an agent with two folders has a row for each.
     */
    private static function agentRowOf(WorkingAgent $agent, int $index): ProjectRowData
    {
        return ProjectRowData::from([
            'key' => "{$agent->actorId}-{$index}",
            'text' => $agent->name,
            'line' => $agent->place,
            'badge' => $agent->badge->getOrCall(Optional::create(...)),
            'state' => $agent->state->getOrCall(Optional::create(...)),
            'actions' => [...$agent->review],
        ]);
    }

    /**
     * The project's Docker: its switch, what it is for, and each folder that used it.
     */
    private function dockerSectionOf(Project $project): ProjectSectionData
    {
        $isOn = $project->is_docker_allowed;
        $folders = [];

        if ($isOn) {
            $folders = array_map($this->dockerRowOf(...), $project->dockerStores->values()->all());
        }

        $switch = ProjectSwitchData::from([
            'isOn' => $isOn,
            'word' => $isOn ? __('projects.page.docker.on') : __('projects.page.docker.off'),
            'action' => ProjectActionsData::dockerSwitchOf($project),
        ]);

        return ProjectSectionData::from([
            'title' => __('projects.docker.title'),
            'switch' => $switch,
            'text' => $isOn
                ? $this->dockerStartNotes->of($project->id)->getOrElse(__('projects.page.docker.on_line'))
                : __('projects.page.docker.off_line'),
            'rows' => $folders,
        ]);
    }

    /**
     * Where the project's tests run, with the switch only for who may choose it.
     */
    private function testsSectionOf(Project $project): ProjectSectionData
    {
        $isOn = $project->tests_run_on->is(TestsRunOn::YourMachines);
        $word = $isOn ? __('projects.tests.your_machines') : __('projects.tests.beside_agent');

        if (! $this->testsChooser->mayChoose($this->current->actor(), $project)) {
            return ProjectSectionData::from([
                'title' => __('projects.tests.title'),
                'text' => $word,
            ]);
        }

        $switch = ProjectSwitchData::from([
            'isOn' => $isOn,
            'word' => $word,
            'action' => ProjectActionsData::testsSwitchOf($project),
        ]);

        return ProjectSectionData::from([
            'title' => __('projects.tests.title'),
            'switch' => $switch,
        ]);
    }

    /**
     * One folder that used Docker: its last use and whether its Docker runs; a refused one says what to do.
     */
    private function dockerRowOf(FolderDocker $store): ProjectRowData
    {
        $state = DockerState::of($store->status);

        return ProjectRowData::from([
            'key' => $store->id,
            'text' => $store->folderLabel(),
            'line' => $state->line()->getOrElse(__('projects.page.docker.last_used', [
                'time' => $store->used_at->ago(),
            ])),
            'state' => ReaderStateData::of($state->shortLabel(), $state->tone()),
        ]);
    }

    /**
     * The backups of files on this server, with Back up and the newest one; none for a project without such files or backups.
     *
     * @param  Project  $project
     * @return Option<ProjectSectionData>
     */
    private static function backupSectionOf(Project $project): Option
    {
        $hasFiles = $project->readySources->isNotEmpty();

        $backUp = Option::when(
            $hasFiles,
            static fn (): PageActionData => ProjectActionsData::backUpActionOf($project),
        );

        $rows = [
            ...Option::fromValue($project->runningBackup)->map(self::runningBackupRowOf(...)),
            ...Option::fromValue($project->lastBackup)->map(self::lastBackupRowOf(...)),
        ];

        return Option::when($hasFiles || $rows !== [], static fn (): ProjectSectionData => ProjectSectionData::from([
            'title' => __('projects.reader.backups'),
            'action' => $backUp->getOrCall(Optional::create(...)),
            'text' => $rows === [] ? __('projects.page.backups.none') : Optional::create(),
            'rows' => $rows,
        ]));
    }

    /**
     * The backup being made, with how far it came.
     */
    private static function runningBackupRowOf(StorageOperation $operation): ProjectRowData
    {
        return ProjectRowData::from([
            'key' => $operation->id,
            'text' => __('projects.reader.backup_running'),
            'line' => $operation->backupLine(),
        ]);
    }

    /**
     * When the newest backup was made, whether it was tested, where it lies, and Restore.
     */
    private static function lastBackupRowOf(ProjectBackup $backup): ProjectRowData
    {
        $line = __('projects.reader.backup_line', [
            'test' => self::restoreTestOf($backup),
            'disk' => $backup->disk->label(),
        ]);

        return ProjectRowData::from([
            'key' => $backup->id,
            'text' => __('projects.reader.last_backup', ['time' => $backup->created_at?->ago()]),
            'line' => $line,
            'actions' => [ProjectActionsData::restoreActionOf($backup)],
        ]);
    }

    /**
     * Whether a restore of the backup was tested, or why not.
     */
    private static function restoreTestOf(ProjectBackup $backup): string
    {
        if ($backup->is_restore_tested) {
            return __('projects.reader.backup_tested');
        }

        return $backup->restore_fault->getOrElse(__('projects.reader.backup_not_tested'));
    }

    /**
     * The number of the project, the letters of its tasks, when it was added and by whom.
     *
     * @param  Project  $project
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Project $project): array
    {
        return [
            ReaderFieldData::from([
                'label' => __('projects.page.about.number'),
                'value' => (string) $project->number,
            ]),
            ReaderFieldData::from([
                'label' => __('projects.page.about.letters'),
                'value' => $project->short_name,
                'change' => FieldChangeData::ofCommand(UpdateProjectCommand::class, $project->id, 'shortName'),
            ]),
            ...Option::fromValue(
                $project->created_at,
            )->map(static fn ($time): ReaderFieldData => ReaderFieldData::from([
                'label' => __('projects.page.about.added'),
                'value' => $time->toIso8601String(),
                'isTime' => true,
            ])),
            ReaderFieldData::from([
                'label' => __('projects.page.about.added_by'),
                'value' => $this->names->nameOrGone($project->actor_id),
            ]),
        ];
    }

    /**
     * Ending what the project holds: each linked folder, then the project itself with what is lost.
     */
    private static function removalSectionOf(Project $project): ProjectSectionData
    {
        $folders = $project->storages->filter(static fn (ProjectStorage $storage): bool => $storage->isUnlinkable());

        $folderRows = $folders->map(static fn (ProjectStorage $storage): ProjectRowData => self::unlinkRowOf(
            $storage->location,
            ProjectActionsData::unlinkActionOf($project, $storage),
        ));

        $linkRows = ProjectActionsData::unlinkFolderActionOf($project)->map(
            static fn (PageActionData $unlink): ProjectRowData => self::unlinkRowOf(
                $project->linkedFolder()->getOrElse(__('projects.reader_linked_folder')),
                $unlink,
            ),
        );

        $delete = ProjectRowData::from([
            'key' => 'delete',
            'text' => __('projects.page.removal.delete'),
            'line' => $project->removalLoss(),
            'actions' => [ProjectActionsData::deleteActionOf($project)->asDangerous()],
        ]);

        return ProjectSectionData::from([
            'title' => __('projects.page.removal.title'),
            'rows' => [...$linkRows, ...$folderRows->values(), $delete],
        ]);
    }

    /**
     * Unlinking one folder, whose files stay where they are.
     */
    private static function unlinkRowOf(string $folder, PageActionData $unlink): ProjectRowData
    {
        return ProjectRowData::from([
            'key' => $folder,
            'text' => __('projects.actions.unlink', ['folder' => $folder]),
            'line' => __('projects.page.removal.unlink_line'),
            'actions' => [$unlink->named(__('projects.actions.unlink_folder'))],
        ]);
    }

    /**
     * What the domains add to the page.
     *
     * @return list<ProjectPagePart>
     */
    private function parts(): array
    {
        return $this->journal->extensions()->implementing(ProjectPagePart::class)->make();
    }
}
