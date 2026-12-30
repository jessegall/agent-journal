<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Dto\PackedPrivateFiles;
use Domain\Projects\Dto\ReturnedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectBundleRelationApi;
use Domain\Projects\Resources\ProjectBundleResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * A project's one branch and the record of its transfer through the journal.
 *
 * @property string $id
 * @property string $project_id
 * @property string $source_run_id
 * @property string $reader_run_id
 * @property string $branch
 * @property ClearableOption<string> $requested_commit
 * @property ClearableOption<string> $commit
 * @property BundleSource $source
 * @property BundleStatus $status
 * @property ClearableOption<BundleManifestData> $manifest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $known_commit
 * @property ClearableOption<string> $prepare_command
 * @property list<string> $private_paths
 * @property ClearableOption<string> $extras_bundle_id
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> keptInStore()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withFilesToRead()
 *
 * @mixin \Eloquent
 */
#[Table('project_bundles')]
final class ProjectBundle extends ChildModel
{
    use ProjectBundleRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requested_commit' => Option::NONE,
        'commit' => Option::NONE,
        'known_commit' => Option::NONE,
        'manifest' => Option::NONE,
        'private_paths' => '[]',
        'extras_bundle_id' => Option::NONE,
        'prepare_command' => Option::NONE,
        'status' => BundleStatus::Waiting,
    ];

    /**
     * The bundle's status, location and optional file facts.
     *
     * @column private_paths list<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'requested_commit' => ClearableOption::class,
            'commit' => ClearableOption::class,
            'known_commit' => ClearableOption::class,
            'source' => BundleSource::class,
            'status' => BundleStatus::class,
            'manifest' => ClearableOption::asCast(BundleManifestData::class),
            'private_paths' => 'array',
            'extras_bundle_id' => ClearableOption::class,
            'prepare_command' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Starts recording a branch transfer for its project.
     */
    public static function create(Project $project, OpenProjectBundleData $data, bool $isPrivate = false): self
    {
        $bundle = new self();

        $bundle->setProject($project);

        $bundle->fillFromData($data);

        if ($isPrivate) {
            $bundle->private_paths = $project->also_send;

            $bundle->requested_commit->clear();
        } else {
            foreach ($project->lastBundledCommit($data->sourceRunId) as $commit) {
                $bundle->known_commit = $commit;
            }

            if (! $data->source->isReturn()) {
                $bundle->prepare_command = $project->prepare_command;
            }
        }

        $bundle->save();

        return $bundle;
    }

    /**
     * Links the private files reserved separately for this branch transfer.
     */
    public function attachExtras(self $extras): void
    {
        $this->extras_bundle_id = $extras->id;

        $this->save();
    }

    /**
     * Grants the destination run the private files of a verified snapshot.
     */
    public function movePrivateFilesTo(self $bundle): void
    {
        $this->assertHoldsSnapshotFiles();

        $this->reader_run_id = $bundle->reader_run_id;

        $this->save();
    }

    // ----------[ Mutations ]----------

    /**
     * Makes a checked bundle available and records when a pack was refused.
     *
     * @param  Option<PackedBundle|PackedPrivateFiles>  $packed
     * @return void
     */
    public function recordPack(Option $packed = new None()): void
    {
        if ($this->status->isNot(BundleStatus::Waiting) && $this->status->isNot(BundleStatus::Checking)) {
            return;
        }

        foreach ($packed as $bundle) {
            if ($bundle instanceof PackedPrivateFiles && $this->hasPrivateFiles()) {
                $this->manifest = $bundle->manifest;
                $this->status = BundleStatus::Ready;

                $this->save();

                return;
            }

            if (! $bundle instanceof PackedBundle || $this->hasPrivateFiles() || ! $this->matchesRequestedCommit($bundle)) {
                break;
            }

            $this->manifest = $bundle->manifest;
            $this->commit = $bundle->commit;
            $this->status = BundleStatus::Ready;

            $this->save();

            return;
        }

        $this->refuse();
    }

    /**
     * Whether the sending run still owns this upload and the file facts match its first part.
     */
    public function canReceive(DriverRunContract $run, BundleManifestData $manifest): bool
    {
        if ($this->source_run_id !== $run->id || ! $run->isActive() || $this->status->isNot(BundleStatus::Waiting)) {
            return false;
        }

        return $this->manifest->map($manifest->equals(...))->getOrElse(true);
    }

    /**
     * Reserves the size and digest agreed by every part of the transfer.
     */
    public function recordManifest(BundleManifestData $manifest): void
    {
        if ($this->manifest->isEmpty()) {
            $this->manifest = $manifest;

            $this->save();
        }
    }

    /**
     * Queues verification after the final part, or from the confirmed commit already in the store.
     *
     * @param  Option<string>  $reuse
     * @return bool
     */
    public function queueVerification(Option $reuse = new None()): bool
    {
        if ($this->hasPrivateFiles() && $reuse->isDefined()) {
            return false;
        }

        $hasSource = $this->hasKnownSource($reuse);

        if (! $hasSource || $this->status->isNot(BundleStatus::Waiting)) {
            return false;
        }

        $this->status = BundleStatus::Checking;

        $this->save();

        return true;
    }

    /**
     * Records that the bundle could not be packed or accepted.
     */
    private function refuse(): void
    {
        $this->status = BundleStatus::Refused;

        $this->save();
    }

    /**
     * Records that the assigned source could not provide the requested branch.
     */
    public function refuseUpload(): bool
    {
        if ($this->status->isNot(BundleStatus::Waiting)) {
            return false;
        }

        $this->refuse();

        return true;
    }

    /**
     * Records that the project has the returned branch.
     */
    public function publish(ReturnedBundle $receipt): bool
    {
        if ($this->reader_run_id !== $receipt->runId || ! $this->commit->isSameAs($receipt->commit)) {
            return false;
        }

        if ($this->status->is(BundleStatus::Published)) {
            return true;
        }

        if ($this->status->isNot(BundleStatus::Ready) || ! $this->acceptsBranchReceipt()) {
            return false;
        }

        $this->status = BundleStatus::Published;

        $this->save();

        return true;
    }

    /**
     * Whether this bundle returns a branch to its owner's repository.
     */
    private function acceptsBranchReceipt(): bool
    {
        return $this->source->is(BundleSource::Machine) || $this->source->is(BundleSource::ProjectReturn);
    }

    /**
     * Acknowledges private files after the authorized reader has installed them.
     */
    public function completePrivateFiles(ReturnedBundle $receipt): bool
    {
        if (! $this->hasPrivateFiles()
            || $this->reader_run_id !== $receipt->runId
            || ! $this->matchesReceipt($receipt)) {
            return false;
        }

        if ($this->status->is(BundleStatus::Published)) {
            return true;
        }

        if ($this->status->isNot(BundleStatus::Ready)) {
            return false;
        }

        $this->status = BundleStatus::Published;

        $this->save();

        return true;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this upload holds only the ignored paths explicitly selected for the copy.
     */
    public function hasPrivateFiles(): bool
    {
        return $this->private_paths !== [];
    }

    /**
     * Whether the reader acknowledged the exact private payload sent to it.
     */
    private function matchesReceipt(ReturnedBundle $receipt): bool
    {
        return $receipt->digest->isDefined()
            && $this->manifest->map(static fn (BundleManifestData $manifest): string => $manifest->digest)
                ->isSameAs($receipt->digest);
    }

    /**
     * Whether the pack contains the requested commit when one was specified.
     */
    private function matchesRequestedCommit(PackedBundle $bundle): bool
    {
        return $this->requested_commit->map($bundle->matches(...))->getOrElse(true);
    }

    // ----------[ Relations ]----------

    /**
     * The project whose branch is travelling.
     *
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Getters ]----------

    /**
     * The names, commit and size the caller can see.
     */
    #[Override]
    public function asResource(): ProjectBundleResource
    {
        return ProjectBundleResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses anything but a ready snapshot that holds private files.
     */
    private function assertHoldsSnapshotFiles(): void
    {
        if ($this->source->isNot(BundleSource::Snapshot)
            || ! $this->hasPrivateFiles()
            || $this->status->isNot(BundleStatus::Ready)) {
            throw ProjectRefused::bundleOwner();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the bundles whose commit stays in the project's Git store.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function keptInStore(Builder $query): void
    {
        $query->whereNotNull('commit')
            ->where('source', '!=', BundleSource::Snapshot)
            ->whereIn('status', [BundleStatus::Ready, BundleStatus::Published]);
    }

    /**
     * Keeps the bundles whose files somebody still sends, checks or gets. The branch of a snapshot stands in the project's
     * Git store once it is checked, so of a snapshot only the private files stay.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withFilesToRead(Builder $query): void
    {
        $query->where(self::waitingOrStillRead(...));
    }

    /**
     * The snapshots a move can still take the private files of the bundle from: the newest of its run, and one that is
     * being moved.
     */
    private static function snapshotsThatNeedPrivateFiles(Query\Builder $snapshots): void
    {
        $snapshots->from('project_bundles as snapshots')
            ->whereColumn('snapshots.extras_bundle_id', 'project_bundles.id')
            ->where(self::depotOrNewest(...));
    }

    /**
     * Keeps the bundles the run sent or received.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function forRun(Builder $query, string $runId): void
    {
        $query->where(static fn (Builder $either): Builder => $either
            ->where('source_run_id', $runId)
            ->orWhere('reader_run_id', $runId));
    }

    /**
     * Whether the source is already there.
     *
     * @param  Option<string>  $reuse
     * @return bool
     */
    private function hasKnownSource(Option $reuse = new None()): bool
    {
        if (! $reuse->isDefined()) {
            return $this->manifest->isDefined();
        }

        return $this->known_commit->isSameAs($reuse);
    }

    /**
     * Narrows the bundles to those waiting or being checked and ready ones still read.
     *
     * @param  Builder<self>  $bundles
     */
    private static function waitingOrStillRead(Builder $bundles): void
    {
        $bundles->whereIn('status', [BundleStatus::Waiting, BundleStatus::Checking])->orWhere(self::readyStillRead(...));
    }

    /**
     * Narrows the bundles to the ready ones whose files are still read.
     *
     * @param  Builder<self>  $ready
     */
    private static function readyStillRead(Builder $ready): void
    {
        $ready->where('status', BundleStatus::Ready)->where(self::noSnapshotOrNeeded(...));
    }

    /**
     * Narrows the bundles to those that are no snapshot and snapshots whose private files are needed.
     *
     * @param  Builder<self>  $either
     */
    private static function noSnapshotOrNeeded(Builder $either): void
    {
        $either->where('source', '!=', BundleSource::Snapshot)
            ->orWhereExists(self::snapshotsThatNeedPrivateFiles(...));
    }

    /**
     * Narrows the snapshots to the depot's and the newest of its run.
     */
    private static function depotOrNewest(Query\Builder $either): void
    {
        $either->where('snapshots.source', BundleSource::SnapshotDepot)->orWhereNotExists(self::newerSnapshot(...));
    }

    /**
     * Selects a ready snapshot of the same run that is newer.
     */
    private static function newerSnapshot(Query\Builder $newer): void
    {
        $newer->from('project_bundles as newer')
            ->whereColumn('newer.source_run_id', 'snapshots.source_run_id')
            ->whereColumn('newer.id', '>', 'snapshots.id')
            ->where('newer.source', BundleSource::Snapshot)
            ->where('newer.status', BundleStatus::Ready)
            ->whereNotNull('newer.commit');
    }
}
