<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\WayData;
use App\Http\Enums\StateTone;
use Domain\Projects\Contracts\PlacedProjectPagePart;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Data\ProjectSectionData;
use Domain\Projects\Data\ProjectSwitchData;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageOperation;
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
        private DockerStateReader $docker,
    ) {}

    /**
     * The page of the project, with every domain's part in the order the domains are enabled.
     */
    public function read(Project $project): ProjectPageData
    {
        $project->load(self::SHOWN_RELATIONS);

        $agents = $this->agents->agentsOf($project);
        $moments = [...$this->moments->momentsOf($project), ...ProjectMomentReader::startsOf($agents)];
        $page = $this->ownPageOf($project, $agents)->withMoments(...$moments);

        foreach ($this->parts() as $part) {
            $page = $part->addTo($page, $project->id);
        }

        return $page;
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
        $placed = [];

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

        return ProjectPageData::builder()->state($this->stateOf($project))->facts($isWorkedIn ? self::factsOf($project, $agents) : [])->notices($this->notices->noticesOf($project))->waysTitle(__('projects.page.ways.title'))->ways($isEmpty ? self::waysOf($project) : [])->files($files->getOrCall(Optional::create(...)))->agents($hasAgentSection ? self::agentSectionOf($agents) : Optional::create())->chats(Optional::create())->docker($hasFiles ? $this->dockerSectionOf($project) : Optional::create())->backups(self::backupSectionOf($project)->getOrCall(Optional::create(...)))->momentsTitle(__('projects.page.moments.title'))->factsTitle(__('projects.page.about.title'))->fields($this->fieldsOf($project))->removal(self::removalSectionOf($project))->hasWatchedComputer(Option::fromValue($project->link)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents())
            ->isDefined())->build();
    }

    /**
     * How the project stands: ready when agents can work in it, else what keeps them from it.
     */
    private function stateOf(Project $project): ReaderStateData
    {
        if ($project->readySources->isNotEmpty()) {
            return ReaderStateData::of(__('projects.page.state.ready'), StateTone::Good);
        }

        $expected = $project->storages->first(
            static fn (ProjectStorage $storage): bool => ! ProjectPlaceReader::isOnlyOnComputer($project, $storage),
        );

        foreach (Option::fromValue($expected) as $storage) {
            return self::storageStateOf($storage);
        }

        if ($this->notices->offlineLinkOf($project)->isDefined()) {
            return ReaderStateData::of(__('projects.page.state.computer_offline'), StateTone::Warn);
        }

        if ($project->isLinked()) {
            return self::linkedStateOf($project);
        }

        return ReaderStateData::of(__('projects.page.state.no_files'), StateTone::Quiet);
    }

    /**
     * How files that are not ready stand.
     */
    private static function storageStateOf(ProjectStorage $storage): ReaderStateData
    {
        $tone = $storage->status->isReconnectable() ? StateTone::Danger : StateTone::Waiting;

        return ReaderStateData::of($storage->status->label(), $tone);
    }

    /**
     * A project whose files are only on a user's own machine: ready when agents work there, else without files on this
     * server.
     */
    private static function linkedStateOf(Project $project): ReaderStateData
    {
        $isWorkedIn = Option::fromValue($project->link)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents() || $link->keeps_files)
            ->isDefined();

        if ($isWorkedIn) {
            return ReaderStateData::of(__('projects.page.state.ready'), StateTone::Good);
        }

        return ReaderStateData::of(__('projects.page.state.no_server_files'), StateTone::Quiet);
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
        $folder = ProjectActionsData::connectAction()->named(__('projects.page.ways.folder'));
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

        $switch = ProjectSwitchData::from([
            'isOn' => $isOn,
            'word' => $isOn ? __('projects.page.docker.on') : __('projects.page.docker.off'),
            'action' => ProjectActionsData::dockerSwitchOf($project),
        ]);

        return ProjectSectionData::from([
            'title' => __('projects.docker.title'),
            'switch' => $switch,
            'text' => $isOn ? __('projects.page.docker.on_line') : __('projects.page.docker.off_line'),
            'rows' => $isOn ? array_map($this->dockerRowOf(...), $project->dockerStores->values()->all()) : [],
        ]);
    }

    /**
     * One folder that used Docker: its last use and whether its Docker runs; a refused one says what to do.
     */
    private function dockerRowOf(FolderDocker $store): ProjectRowData
    {
        $state = $this->docker->stateOf($store);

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

        $rows = [
            ...Option::fromValue($project->runningBackup)->map(self::runningBackupRowOf(...)),
            ...Option::fromValue($project->lastBackup)->map(self::lastBackupRowOf(...)),
        ];

        return Option::when($hasFiles || $rows !== [], static fn (): ProjectSectionData => ProjectSectionData::from([
            'title' => __('projects.reader.backups'),
            'action' => $hasFiles ? ProjectActionsData::backUpActionOf($project) : Optional::create(),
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
        $tested = ProjectReaderData::restoreTestOf($backup);

        return ProjectRowData::from([
            'key' => $backup->id,
            'text' => __('projects.reader.last_backup', ['time' => $backup->created_at?->ago()]),
            'line' => "{$tested} {$backup->disk->label()}",
            'actions' => [ProjectActionsData::restoreActionOf($backup)],
        ]);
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
            ]),
            ...Option::fromValue($project->created_at)->map(static fn ($time): ReaderFieldData => ReaderFieldData::from([
                'label' => __('projects.page.about.added'),
                'value' => $time->toIso8601String(),
                'isTime' => true,
            ])),
            ReaderFieldData::from([
                'label' => __('projects.page.about.added_by'),
                'value' => $this->names->nameOf($project->actor_id),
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
            'line' => self::lossOf($project),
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
     * What deleting this project loses.
     */
    private static function lossOf(Project $project): string
    {
        $holdsFiles = $project->storages->contains(static fn (ProjectStorage $storage): bool => $storage->type->is(
            StorageType::Volume,
        )
            && $storage->status->is(ProjectStorageStatus::Ready));

        if ($holdsFiles) {
            return __('projects.page.removal.files_lost');
        }

        if ($project->hasFolder()) {
            return __('projects.page.removal.folder_stays');
        }

        return __('projects.page.removal.nothing_lost');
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
