<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectFilesData;
use Domain\Projects\Data\ProjectMovesData;
use Domain\Projects\Data\ProjectPlaceData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Support\FolderWorkQueue;
use Spatie\LaravelData\Optional;

/**
 * Reads the places the files of a project are in, for its page: the linked computer, this server and the repository, with
 * what goes between them, and the earlier files and copies that are kept.
 */
final readonly class ProjectPlaceReader
{
    public function __construct(private FolderWorkQueue $queue) {}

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
    private function placedFilesOf(Project $project, Option $storage): ProjectFilesData
    {
        $link = Option::fromValue($project->link)->filter(self::isLinked(...));

        $places = [
            ...$link->map(fn (ProjectLink $linked): ProjectPlaceData => $this->computerOf($project, $linked)),
            $storage->map(static fn (ProjectStorage $shown): ProjectPlaceData => self::serverOf($project, $shown))
                ->getOrCall(self::emptyServer(...)),
            ...$project->remoteAddress()->map(self::repositoryAt(...)),
        ];

        $rows = $project->storages
            ->reject(static fn (ProjectStorage $kept): bool => $storage->filter($kept->is(...))->isDefined())
            ->reject(static fn (ProjectStorage $kept): bool => $kept->awaitsAccess())
            ->reject(static fn (ProjectStorage $kept): bool => self::isOnlyOnComputer($project, $kept))
            ->reject(self::isUnfilled(...))
            ->map(static fn (ProjectStorage $kept): ProjectRowData => self::rowOf($project, $kept));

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
            ->reject(static fn (ProjectStorage $storage): bool => self::isOnlyOnComputer($project, $storage))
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
     * Whether the files are the linked folder of a computer, which this server cannot reach.
     */
    public static function isOnlyOnComputer(Project $project, ProjectStorage $storage): bool
    {
        return $storage->status->is(ProjectStorageStatus::NotChecked) && Option::fromValue($project->link)
            ->filter(static fn (ProjectLink $link): bool => $link->holdsFolderOf($storage))
            ->isDefined();
    }

    /**
     * The computer of a user with the linked folder, and sending and getting files under it.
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

        return ProjectPlaceData::from([
            'key' => 'computer',
            'icon' => Icon::Laptop,
            'name' => $link->machine->getOrElse(__('projects.page.places.computer')),
            'state' => $link->allowsAgents() ? $this->presenceOf($link) : Optional::create(),
            'location' => $link->folder->getOrCall(Optional::create(...)),
            'note' => $isNoteShown ? $link->agentWorkLine() : Optional::create(),
            'command' => ReaderFieldData::from([
                'label' => __('projects.reader_open_line'),
                'value' => ProjectReaderData::OPEN_LINE,
                'isCopyable' => true,
                'isTime' => false,
            ]),
            'moves' => new ProjectMovesData(self::sentLineOf($project), $moves),
            'actions' => [
                ...ProjectActionsData::keepFilesActionOf($project),
                ...ProjectActionsData::stopAgentsActionOf($project),
            ],
        ]);
    }

    /**
     * Whether the computer is connected now, for one agents may work on.
     */
    private function presenceOf(ProjectLink $link): ReaderStateData
    {
        if ($this->queue->isMachineOnline($link)) {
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

        $sent = $project->recentTransfers->first(static fn (ProjectTransfer $transfer): bool => $transfer->direction->is(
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
        $agentsNote = __('projects.page.places.agents_work_here');

        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::SERVER,
            'icon' => Icon::Journal,
            'name' => __('projects.page.places.server'),
            'state' => self::storageStateOf($storage),
            'location' => $isFolder ? $storage->location : Optional::create(),
            'note' => $storage->note->getOrElse($isUsed ? $agentsNote : Optional::create()),
            'space' => ProjectReaderData::spaceOf($storage)
                ->filter(static fn (): bool => $storage->status->is(ProjectStorageStatus::Ready))
                ->getOrCall(Optional::create(...)),
            'actions' => $isUsed && $isFolder ? [ProjectActionsData::moveActionOf($project)] : [],
        ]);
    }

    /**
     * How the files stand, and when ready ones were last checked.
     */
    private static function storageStateOf(ProjectStorage $storage): ReaderStateData
    {
        $label = $storage->status->label();

        if ($storage->status->isReconnectable()) {
            return ReaderStateData::of($label, StateTone::Danger);
        }

        if ($storage->status->isNot(ProjectStorageStatus::Ready)) {
            return ReaderStateData::of($label, StateTone::Quiet);
        }

        foreach ($storage->checked_at as $checkedAt) {
            $checked = __('projects.page.places.checked', [
                'state' => $label,
                'time' => CarbonImmutable::parse($checkedAt)->ago(),
            ]);

            return ReaderStateData::of($checked, StateTone::Good);
        }

        return ReaderStateData::of($label, StateTone::Good);
    }

    /**
     * This server while a project has its files only on a computer.
     */
    private static function emptyServer(): ProjectPlaceData
    {
        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::SERVER,
            'icon' => Icon::Journal,
            'name' => __('projects.page.places.server'),
            'isEmpty' => true,
            'note' => __('projects.page.places.no_server_files'),
        ]);
    }

    /**
     * The repository at the address, which opens on its site when that is known.
     */
    private static function repositoryAt(string $address): ProjectPlaceData
    {
        $location = ProjectSource::repositoryOf($address);
        $site = ProjectSource::siteOf($address);

        return ProjectPlaceData::from([
            'key' => ProjectPlaceData::REPOSITORY,
            'icon' => $site->isDefined() ? Icon::Github : Icon::Branch,
            'name' => $site->isDefined() ? __('projects.page.places.github') : __('projects.source.git'),
            'location' => $location,
            'actions' => [
                ...$site->map(static fn (string $href): PageActionData => PageActionData::visit(
                    __('projects.page.places.open'),
                    $href,
                )->withIcon(Icon::OpenOutside)),
            ],
        ]);
    }

    /**
     * Files the project does not work with now, with using them, taking them again or deleting them.
     */
    private static function rowOf(Project $project, ProjectStorage $storage): ProjectRowData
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
            'line' => self::rowLineOf($storage),
            'actions' => [...$use, ...$reconnect, ...$delete],
        ]);
    }

    /**
     * That ready files are kept until they are deleted, or how others stand and why.
     */
    private static function rowLineOf(ProjectStorage $storage): string
    {
        if ($storage->isSwitchable()) {
            return __('projects.page.places.kept');
        }

        return implode(' · ', [$storage->status->label(), ...$storage->note]);
    }

    /**
     * Whether the link is linked to a folder.
     */
    private static function isLinked(ProjectLink $link): bool
    {
        return $link->status->is(ProjectLinkStatus::Linked);
    }
}
