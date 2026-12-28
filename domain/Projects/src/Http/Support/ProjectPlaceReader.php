<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\UsageData;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectFilesData;
use Domain\Projects\Data\ProjectMovesData;
use Domain\Projects\Data\ProjectPlaceData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Dto\RepositoryHost;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Support\RepositoryHostReader;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;

/**
 * Reads the places the files of a project are in, for its page: the linked machine of a user, this server and the
 * repository, with what goes between them, and the earlier files and copies that are kept.
 */
final readonly class ProjectPlaceReader
{
    /**
     * The line a user runs in the linked folder to open the journal there.
     */
    private const string OPEN_LINE = 'journal';

    public function __construct(
        private FolderWorkQueue $queue,
        private ActorNameReader $names,
        private RepositoryHostReader $hosts,
    ) {}

    /**
     * The files of the project; none while it has no place for them.
     *
     * @param  Project  $project
     * @return Option<ProjectFilesData>
     */
    public function filesOf(Project $project): Option
    {
        $storage = self::shownStorageOf($project);
        $hasPlace = $storage->isDefined() || $project->isLinked();

        return Option::when($hasPlace, fn (): ProjectFilesData => $this->placedFilesOf($project, $storage));
    }

    /**
     * The files of a project with a place for them.
     *
     * @param  Project  $project
     * @param  Option<ProjectStorage>  $storage
     * @return ProjectFilesData
     */
    private function placedFilesOf(Project $project, Option $storage = new None()): ProjectFilesData
    {
        $link = Option::fromValue($project->link)->filter(static fn (ProjectLink $link): bool => $link->isLinked());

        $places = [
            ...$link->map($this->computerOf($project, ?)),
            $storage->map(self::serverOf($project, ?))
                ->getOrCall(static fn (): ProjectPlaceData => self::emptyServerOf($project)),
            ...$project->remoteAddress()->map($this->repositoryAt(...)),
        ];

        $owners = $this->worktreeOwnersOf($project);

        $rows = $project->storages
            ->reject(static fn (ProjectStorage $kept): bool => $storage->filter($kept->is(...))->isDefined())
            ->reject(static fn (ProjectStorage $kept): bool => $kept->awaitsAccess())
            ->reject($project->isOnlyOnComputer(...))
            ->reject(self::isUnfilled(...))
            ->map(self::folderOf($project, ?, $owners));

        return ProjectFilesData::from([
            'title' => __('projects.reader.files'),
            'action' => ProjectActionsData::inspectionOf($project),
            'places' => $places,
            'rows' => $rows->values()->all(),
        ]);
    }

    /**
     * The files on this server the page shows as the project's own: those in use, else those that should be.
     *
     * @param  Project  $project
     * @return Option<ProjectStorage>
     */
    private static function shownStorageOf(Project $project): Option
    {
        $expected = $project->storages
            ->reject($project->isOnlyOnComputer(...))
            ->first(self::isPlace(...));

        return Option::fromValue($project->readySources->first())->orElse(Option::fromValue($expected));
    }

    /**
     * Whether the project's own files should be here: in a connected folder, or in a volume that went missing. A volume that
     * was never filled is no place yet.
     */
    private static function isPlace(ProjectStorage $storage): bool
    {
        $isOwn = $storage->purpose->is(StoragePurpose::Repository) && ! $storage->awaitsAccess();

        return $isOwn && ($storage->type->is(StorageType::Folder) || $storage->status->isReconnectable());
    }

    /**
     * Whether it is a volume made for the project's files that never got them, such as that of a clone that failed.
     */
    private static function isUnfilled(ProjectStorage $storage): bool
    {
        return $storage->type->is(StorageType::Volume)
            && $storage->purpose->is(StoragePurpose::Repository)
            && $storage->status->isOneOf(ProjectStorageStatus::NotChecked, ProjectStorageStatus::WaitingForFiles);
    }

    /**
     * The machine of a user with the linked folder, and sending and getting files under it.
     */
    private function computerOf(Project $project, ProjectLink $link): ProjectPlaceData
    {
        $hasServerFiles = $project->readySources->isNotEmpty();
        $needsFiles = ! $hasServerFiles && ! $link->allowsAgents() && ! $link->keeps_files;
        $isNoteShown = $link->allowsAgents() || $link->keeps_files || $needsFiles;

        $moves = [
            ProjectActionsData::sendActionOf($project),
            ...Option::when($hasServerFiles, static fn (): PageActionData => ProjectActionsData::getActionOf($project)),
        ];

        $presence = Option::when($link->allowsAgents(), fn (): ReaderStateData => $this->presenceOf($link));

        return ProjectPlaceData::from([
            'key' => 'computer',
            'icon' => Icon::Laptop,
            'name' => $link->machine->getOrElse(__('projects.page.places.computer')),
            'state' => $presence->getOrCall(Optional::create(...)),
            'location' => $link->folder->getOrCall(Optional::create(...)),
            'note' => $isNoteShown ? $link->agentWorkLine() : Optional::create(),
            'command' => ReaderFieldData::from([
                'label' => __('projects.reader_open_line'),
                'value' => self::OPEN_LINE,
                'isCopyable' => true,
            ]),
            'moves' => ProjectMovesData::from([
                'line' => self::sentLineOf($project),
                'actions' => $moves,
            ]),
            'actions' => [
                ...ProjectActionsData::keepFilesActionOf($project),
                ...ProjectActionsData::stopAgentsActionOf($project),
            ],
        ]);
    }

    /**
     * Whether the machine is connected now, for one agents may work on.
     */
    private function presenceOf(ProjectLink $link): ReaderStateData
    {
        if ($this->queue->isMachineOnline($link->agents_key_digest)) {
            return ReaderStateData::of(__('projects.page.places.connected'), StateTone::Good);
        }

        return ReaderStateData::of(__('projects.page.places.not_connected'), StateTone::Warn);
    }

    /**
     * When files were last sent and how many, or that none ever were.
     */
    private static function sentLineOf(Project $project): string|Optional
    {
        if ($project->recentTransfers->isEmpty()) {
            return __('projects.page.places.never_sent');
        }

        $sent = $project->recentTransfers->first(static fn (
            ProjectTransfer $transfer,
        ): bool => $transfer->direction->is(
            TransferDirection::Send,
        ));

        return Option::fromValue($sent)
            ->map(static fn (ProjectTransfer $transfer): string => trans_choice(
                'projects.page.places.last_sent',
                $transfer->countChosen(),
                ['time' => $transfer->updated_at?->ago()],
            ))
            ->getOrCall(Optional::create(...));
    }

    /**
     * This server with the files agents work with, how full its disk is, and moving them into its own storage when they lie
     * in a folder.
     */
    private static function serverOf(Project $project, ProjectStorage $storage): ProjectPlaceData
    {
        $isUsed = $storage->is($project->readySources->first());
        $isFolder = $storage->type->is(StorageType::Folder);
        $agentsNote = $isUsed ? __('projects.page.places.agents_work_here') : Optional::create();
        $actions = [];

        if ($isUsed && $isFolder) {
            $actions[] = ProjectActionsData::moveActionOf($project);
        }

        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::SERVER,
            'icon' => Icon::Journal,
            'name' => __('projects.page.places.server'),
            'state' => self::storageStateOf($storage),
            'location' => $isFolder ? $storage->location : Optional::create(),
            'note' => $storage->note->getOrElse($agentsNote),
            'space' => self::spaceOf($storage)
                ->filter(static fn (): bool => $storage->status->is(ProjectStorageStatus::Ready))
                ->getOrCall(Optional::create(...)),
            'actions' => $actions,
        ]);
    }

    /**
     * How full the storage's disk is, with its free space; none while it is not measured.
     *
     * @param  ProjectStorage  $storage
     * @return Option<UsageData>
     */
    private static function spaceOf(ProjectStorage $storage): Option
    {
        $isMeasured = $storage->free_bytes->isDefined() && $storage->total_bytes->getOrElse(0) > 0;

        if (! $isMeasured) {
            return None::create();
        }

        $free = $storage->free_bytes->get();
        $total = $storage->total_bytes->get();

        $space = __('projects.reader.space', [
            'free' => Number::fileSize($free),
            'total' => Number::fileSize($total),
        ]);

        $usage = UsageData::from([
            'label' => $space,
            'percent' => (int) round(($total - $free) / $total * 100),
        ]);

        return new Some($usage);
    }

    /**
     * How the files stand, and when ready ones were last checked.
     */
    private static function storageStateOf(ProjectStorage $storage): ReaderStateData
    {
        $label = $storage->status->label();

        $checked = $storage->checked_at
            ->filter(static fn (): bool => $storage->status->is(ProjectStorageStatus::Ready))
            ->map(static fn (string $checkedAt): string => __('projects.page.places.checked', [
                'state' => $label,
                'time' => CarbonImmutable::parse($checkedAt)->ago(),
            ]));

        return ReaderStateData::of($checked->getOrElse($label), $storage->status->tone());
    }

    /**
     * This server while a project has its files only on a user's own machine, with cloning its repository when it has
     * one.
     */
    private static function emptyServerOf(Project $project): ProjectPlaceData
    {
        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::SERVER,
            'icon' => Icon::Journal,
            'name' => __('projects.page.places.server'),
            'isEmpty' => true,
            'state' => self::cloneStateOf($project),
            'note' => self::emptyServerNoteOf($project),
            'actions' => self::cloneActionsOf($project),
        ]);
    }

    /**
     * That the project's repository is being cloned; nothing while it is not.
     */
    private static function cloneStateOf(Project $project): ReaderStateData|Optional
    {
        if ($project->runningClone()->isEmpty()) {
            return Optional::create();
        }

        return ReaderStateData::of(__('projects.page.places.cloning'), StateTone::Waiting);
    }

    /**
     * How the project gets files on this server.
     */
    private static function emptyServerNoteOf(Project $project): string
    {
        if ($project->cloneAddress()->isDefined()) {
            return __('projects.page.places.no_server_files_clone');
        }

        return __('projects.page.places.no_server_files');
    }

    /**
     * Cloning the project's repository; nothing for a project without one, or while that goes on.
     *
     * @param  Project  $project
     * @return list<PageActionData>
     */
    private static function cloneActionsOf(Project $project): array
    {
        if ($project->cloneAddress()->isEmpty() || $project->runningClone()->isDefined()) {
            return [];
        }

        return [ProjectActionsData::cloneActionOf($project)];
    }

    /**
     * The repository at the address, which opens at its service when that is known.
     */
    private function repositoryAt(string $address): ProjectPlaceData
    {
        $host = $this->hosts->hostOf($address);

        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::REPOSITORY,
            'icon' => $host->map(static fn (RepositoryHost $at): Icon => $at->icon)->getOrElse(Icon::Branch),
            'name' => $host
                ->map(static fn (RepositoryHost $at): string => $at->name)
                ->getOrElse(__('projects.source.git')),
            'location' => $this->hosts->nameOf($address),
            'actions' => [
                ...$host->map(static fn (RepositoryHost $at): PageActionData => PageActionData::visit(
                    __('core.frontend.words.open'),
                    $at->href,
                )->withIcon(Icon::OpenOutside)),
            ],
        ]);
    }

    /**
     * The name of the agent each worktree of the project was made for, by the id of the worktree.
     *
     * @param  Project  $project
     * @return array<string, string>
     */
    private function worktreeOwnersOf(Project $project): array
    {
        $worktrees = $project->storages->where('purpose', StoragePurpose::Worktree)->loadMissing('activeCheckouts');
        $actorIds = $worktrees->pluck('activeCheckouts')->flatten()->pluck('actor_id', 'storage_id');
        $names = $this->names->namesOf($actorIds->values()->all());

        return $actorIds
            ->map(static fn (string $actorId): string => $names[$actorId] ?? $actorId)
            ->all();
    }

    /**
     * Files the project does not work with now, with using them, taking them again or deleting them.
     *
     * @param  Project  $project
     * @param  ProjectStorage  $storage
     * @param  array<string, string>  $owners  the name of the agent of each worktree, by the id of the worktree
     * @return ProjectRowData
     */
    private static function folderOf(Project $project, ProjectStorage $storage, array $owners): ProjectRowData
    {
        $use = Option::when(
            $storage->isSwitchable(),
            static fn (): PageActionData => ProjectActionsData::switchActionOf($project, $storage)->named(
                __('projects.page.places.use'),
            ),
        );

        $reconnect = Option::when(
            $storage->status->isReconnectable(),
            static fn (): PageActionData => ProjectActionsData::reconnectActionOf($storage),
        );

        $delete = Option::when(
            $storage->isDeletable(),
            static fn (): PageActionData => ProjectActionsData::deleteStorageActionOf($storage),
        );

        return ProjectRowData::from([
            'key' => $storage->id,
            'text' => $storage->label(),
            'line' => self::folderLineOf($storage, Option::fromArraysValue($owners, $storage->id)),
            'actions' => [...$use, ...$reconnect, ...$delete],
        ]);
    }

    /**
     * That ready files are kept until they are deleted, or how others stand, why, and whose worktree they are.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<string>  $owner
     * @return string
     */
    private static function folderLineOf(ProjectStorage $storage, Option $owner = new None()): string
    {
        if ($storage->isSwitchable()) {
            return __('projects.page.places.kept');
        }

        return implode(' · ', [$storage->status->label(), ...$storage->note, ...$owner]);
    }
}
