<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dto\ListedFile;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Events\ProjectTransferChosen;
use Domain\Projects\Events\ProjectTransferCompleted;
use Domain\Projects\Events\ProjectTransferConfirmed;
use Domain\Projects\Events\ProjectTransferCreated;
use Domain\Projects\Events\ProjectTransferFailed;
use Domain\Projects\Events\ProjectTransferUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Models\Concerns\Api\ProjectTransferRelationApi;
use Domain\Projects\Resources\ProjectTransferResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Files moving between the project's linked machine and the journal: which way, the machine's file list and its
 * digest, the digest of the journal's list, the commit both started from, whether the history goes along and the
 * preview of what differs.
 *
 * @property string $id
 * @property string $project_id
 * @property TransferDirection $direction
 * @property ProjectTransferStatus $status
 * @property string $machine_list
 * @property string $machine_list_digest
 * @property ClearableOption<string> $server_list_digest
 * @property ClearableOption<string> $base
 * @property bool $includes_history
 * @property ClearableOption<TransferPreviewData> $preview
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $chosen_paths
 * @property ClearableOption<string> $operation_id
 * @property bool $is_separate_copy
 * @property list<string> $left_paths
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forOperation(string $operationId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withDirection(\Domain\Projects\Enums\TransferDirection $direction)
 *
 * @mixin \Eloquent
 */
#[Table('project_transfers')]
final class ProjectTransfer extends ChildModel
{
    use ProjectTransferRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProjectTransferStatus::Previewing,
        'includes_history' => false,
        'is_separate_copy' => false,
        'chosen_paths' => '[]',
        'left_paths' => '[]',
    ];

    /**
     * @column preview \App\Engine\Options\ClearableOption<\Domain\Projects\Data\TransferPreviewData>
     * @column chosen_paths list<string>
     * @column left_paths list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'direction' => TransferDirection::class,
            'status' => ProjectTransferStatus::class,
            'server_list_digest' => ClearableOption::class,
            'base' => ClearableOption::class,
            'includes_history' => 'boolean',
            'is_separate_copy' => 'boolean',
            'preview' => ClearableOption::asCast(TransferPreviewData::class),
            'chosen_paths' => 'array',
            'left_paths' => 'array',
            'operation_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, from the file list the machine sent.
     */
    public static function create(Project $project, CreateProjectTransferData $data): self
    {
        $transfer = new self();

        $transfer->setProject($project);

        $transfer->fillFromData($data);

        $transfer->machine_list_digest = ListedFolder::fromPrinted($data->machineList)->digest;

        $transfer->save();

        $transfer->raise(new ProjectTransferCreated($project->id, $project->number, $transfer->id));

        return $transfer;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes how far the transfer is and what its preview found; files that arrived with some left behind leave the
     * transfer incomplete.
     */
    public function updateWith(Project $project, UpdateProjectTransferData $data): void
    {
        $this->fillFromData($data);

        $this->status = $this->statusAfterPlacing();

        $this->save();

        $this->raise(new ProjectTransferUpdated($project->id, $project->number, $this->id));
    }

    /**
     * Takes the files the owner chose and the storage work that sends them, none when they are got; refused when the
     * transfer is not ready, the machine's list changed since the preview, or a chosen path is not in the preview.
     *
     * @param  Project  $project
     * @param  Option<StorageOperation>  $operation
     * @param  ApplyProjectTransferData  $data
     * @return void
     */
    public function apply(Project $project, Option $operation, ApplyProjectTransferData $data): void
    {
        $this->assertPreviewed();
        $this->assertSameList($data->machineListDigest);
        $this->assertInPreview($data->paths);

        $this->chosen_paths = $data->paths;
        $this->is_separate_copy = $data->isSeparateCopy;
        $this->includes_history = $data->includesHistory;

        $this->operation_id = $operation->map(self::idOf(...));
        $this->status = ProjectTransferStatus::Sending;

        $this->save();

        $this->raise(new ProjectTransferConfirmed($project->id, $project->number, $this->id));
    }

    /**
     * Moves one file of the preview or leaves it out; refused for a file the preview does not move, and when it would leave
     * no file to move.
     */
    public function choose(Project $project, ChooseProjectTransferData $data): void
    {
        $this->assertPreviewed();
        $this->assertInPreview([$data->path]);

        $remaining = array_diff($this->chosenPaths(), [$data->path]);
        $others = array_values($remaining);

        $chosen = $data->isChosen ? [...$others, $data->path] : $others;

        $this->assertAnyChosen($chosen);

        $this->chosen_paths = $chosen;

        $this->save();

        $this->raise(new ProjectTransferChosen($project->id, $project->number, $this->id));
    }

    /**
     * Marks the chosen files as arrived.
     */
    public function complete(Project $project): void
    {
        $this->status = ProjectTransferStatus::Completed;

        $this->save();

        $this->raise(new ProjectTransferCompleted($project->id, $project->number, $this->id));
    }

    /**
     * Marks the send as failed; the project keeps the files it used.
     */
    public function fail(Project $project): void
    {
        $this->status = ProjectTransferStatus::Failed;

        $this->save();

        $this->raise(new ProjectTransferFailed($project->id, $project->number, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the chosen files are moving or arrived already.
     */
    public function isApplied(): bool
    {
        return $this->status->isOneOf(
            ProjectTransferStatus::Sending,
            ProjectTransferStatus::Ready,
            ProjectTransferStatus::Completed,
        );
    }

    /**
     * Whether the files a machine gets are packed and wait to be downloaded.
     */
    public function isReady(): bool
    {
        return $this->status->is(ProjectTransferStatus::Ready);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectTransferResource
    {
        return ProjectTransferResource::from($this);
    }

    /**
     * Each chosen path with the mode and contents id it had on the machine when the owner looked, or none for a file the
     * machine did not have, as lines for the machine's script.
     *
     * @return list<string>
     */
    public function expectedLines(): array
    {
        return $this->machineFiles()->expectedLinesFor($this->chosen_paths);
    }

    /**
     * How many files the transfer moves.
     */
    public function countChosen(): int
    {
        return count($this->chosenPaths());
    }

    /**
     * The files the transfer moves: those the owner chose, or else every change of the preview in its direction that only
     * one side made to a tracked file.
     *
     * @return list<string>
     */
    public function chosenPaths(): array
    {
        if ($this->chosen_paths !== []) {
            return $this->chosen_paths;
        }

        return $this->preview->map($this->defaultPathsIn(...))->getOrElse([]);
    }

    /**
     * The changes of the preview in the transfer's direction, none before the preview is made.
     *
     * @return list<TransferChangeData>
     */
    public function previewedChanges(): array
    {
        return $this->preview->map($this->changesIn(...))->getOrElse([]);
    }

    /**
     * The files the machine listed.
     */
    public function machineFiles(): ListedFolder
    {
        return ListedFolder::fromPrinted($this->machine_list);
    }

    /**
     * The job that moves the chosen files: sending writes them into a copy of the project's files, getting packs them for
     * the machine to download.
     *
     * @param  Project  $project
     * @return Option<BusMessage>
     */
    public function jobOf(Project $project): Option
    {
        return match ($this->direction) {
            TransferDirection::Send => $this->operation_id->flatMap(
                static fn (string $operationId): Option => $project->getOperation($operationId)->jobOf($project),
            ),
            TransferDirection::Get => new Some(new PackProjectTransfer($project->id, $this->id)),
        };
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a choice that leaves no file to move.
     *
     * @param  list<string>  $chosen
     * @return void
     */
    private function assertAnyChosen(array $chosen): void
    {
        if ($chosen === []) {
            throw ProjectRefused::transferNothingChosen();
        }
    }

    /**
     * Refuses a copy of the journal's files that differs from the files the preview was made of.
     */
    public function assertPreviewedAs(ListedFolder $listed): void
    {
        $isUnchanged = $this->server_list_digest->isSameAs(Option::fromValue($listed->digest));

        if (! $isUnchanged) {
            throw ProjectRefused::transferServerChanged();
        }
    }

    /**
     * Refuses a result in which a chosen file differs from the machine's: a sent file with other contents or mode, or a
     * deleted file that is still there.
     */
    public function assertArrivedIn(ListedFolder $result): void
    {
        $machineFiles = $this->machineFiles()->files;

        foreach ($this->chosen_paths as $path) {
            if (! ListedFile::isSameAt($path, $machineFiles, $result->files)) {
                throw ProjectRefused::transferFilesDiffer($path);
            }
        }
    }

    /**
     * Refuses a transfer whose preview is not ready, or whose files were sent already.
     */
    private function assertPreviewed(): void
    {
        if ($this->status->isNot(ProjectTransferStatus::Previewed)) {
            throw ProjectRefused::transferNotReady();
        }
    }

    /**
     * Refuses files chosen from a list other than the one the preview was made of.
     */
    private function assertSameList(string $machineListDigest): void
    {
        $isSameList = $machineListDigest === $this->machine_list_digest;

        if (! $isSameList) {
            throw ProjectRefused::transferListChanged();
        }
    }

    /**
     * Refuses a chosen path the preview does not move in the transfer's direction.
     *
     * @param  list<string>  $paths
     * @return void
     */
    private function assertInPreview(array $paths): void
    {
        $previewed = $this->preview->map($this->previewedPathsIn(...))->getOrElse([]);
        $unknown = array_diff($paths, $previewed);

        if ($unknown !== []) {
            throw ProjectRefused::transferPathUnknown(reset($unknown));
        }
    }

    // ----------[ Internals ]----------

    /**
     * The paths the preview would move in the transfer's direction.
     *
     * @param  TransferPreviewData  $preview
     * @return list<string>
     */
    private function previewedPathsIn(TransferPreviewData $preview): array
    {
        return $preview->pathsToward($this->direction);
    }

    /**
     * The changes of the preview in the transfer's direction that only one side made to a tracked file.
     *
     * @param  TransferPreviewData  $preview
     * @return list<string>
     */
    private function defaultPathsIn(TransferPreviewData $preview): array
    {
        return $preview->defaultPathsToward($this->direction);
    }

    /**
     * The changes of the preview in the transfer's direction.
     *
     * @param  TransferPreviewData  $preview
     * @return list<TransferChangeData>
     */
    private function changesIn(TransferPreviewData $preview): array
    {
        return $preview->changesToward($this->direction);
    }

    /**
     * The id of the storage work.
     */
    private static function idOf(StorageOperation $operation): string
    {
        return $operation->id;
    }

    /**
     * The status, incomplete once the machine left a chosen file alone.
     */
    private function statusAfterPlacing(): ProjectTransferStatus
    {
        if ($this->isLeftBehind()) {
            return ProjectTransferStatus::Incomplete;
        }

        return $this->status;
    }

    /**
     * Whether it is left behind.
     */
    private function isLeftBehind(): bool
    {
        return $this->status->is(ProjectTransferStatus::Completed) && $this->left_paths !== [];
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the records to those with the direction.
     *
     * @param  Builder<self>  $query
     * @param  TransferDirection  $direction
     */
    #[Scope]
    protected function withDirection(Builder $query, TransferDirection $direction): void
    {
        $query->where('direction', $direction);
    }

    /**
     * Limits the records to those of the operation.
     *
     * @param  Builder<self>  $query
     * @param  string  $operationId
     */
    #[Scope]
    protected function forOperation(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
    }

    /**
     * Limits the records to those that moved their files.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function completed(Builder $query): void
    {
        $query->where('status', ProjectTransferStatus::Completed);
    }
}
