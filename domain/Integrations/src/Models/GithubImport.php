<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Bus\Routines\Models\RoutineRun;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Projects\Data\CloneProgressData;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Integrations\Data\GithubCloneOutputData;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Events\GithubImportChanged;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resources\GithubImportResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cloning a repository the owner picked into a new project: the repository, the managed project folder it is cloned
 * into, and while it clones, the digest of the one-clone credential the relay admits.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $repository_id
 * @property string $full_name
 * @property string $export_id
 * @property GithubImportStatus $status
 * @property string|null $credential_digest
 * @property string|null $failure
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property GithubCloneOutputData|null $failure_output
 * @property int|null $progress_percent
 * @property string|null $progress_received
 * @property string|null $clone_run_id
 * @property string|null $credential_generation
 * @property-read RoutineRun|null $cloneRun
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class GithubImport extends JournalModel implements RootModel
{
    use BelongsToOneActor;
    use Linkable;

    /**
     * The failure recorded when GitHub refused the account's token or the repository.
     */
    public const string GITHUB_REFUSED = 'github_refused';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => GithubImportStatus::class,
            'failure_output' => GithubCloneOutputData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's new clone of the repository into the managed folder of the export id, waiting for the folder.
     */
    public static function create(
        ActorReference $owner,
        string $repositoryId,
        string $fullName,
        string $exportId,
    ): self {
        $import = new self();
        $import->setRepository($owner, $repositoryId, $fullName, $exportId);
        $import->saveAndAssert();
        $import->raise(new GithubImportChanged($import->id, $import->status));

        return $import;
    }

    // ----------[ Mutations ]----------

    /**
     * The clone starts, the relay admitting only the credential of this digest.
     */
    public function startCloning(string $credentialDigest): void
    {
        $this->assertWaiting();
        $this->credential_digest = $credentialDigest;
        $this->status = GithubImportStatus::Cloning;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

    /**
     * Records the routine and credential generation authorized for this clone.
     */
    public function followClone(string $runId, string $generation): void
    {
        $this->clone_run_id = $runId;
        $this->credential_generation = $generation;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

    /**
     * Whether the active clone owns this credential generation.
     */
    public function isCloningWithGeneration(string $generation): bool
    {
        return $this->status === GithubImportStatus::Cloning && $this->credential_generation === $generation;
    }

    /**
     * The clone is in the folder: its credential ends.
     */
    public function finish(): void
    {
        $this->assertRunning();
        $this->credential_digest = null;
        $this->status = GithubImportStatus::Cloned;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

    /**
     * The clone failed for the reason given: its credential ends.
     *
     * @param  list<string>  $details
     */
    public function fail(string $failure, array $details): void
    {
        $this->assertRunning();
        $this->credential_digest = null;
        $this->failure = $failure;
        $this->failure_output = GithubCloneOutputData::from(['lines' => $details]);
        $this->status = GithubImportStatus::Failed;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

    /**
     * Stops an active import and revokes its relay credential.
     */
    public function cancel(): void
    {
        if ($this->status->hasEnded()) {
            return;
        }

        $this->credential_digest = null;
        $this->status = GithubImportStatus::Cancelled;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

    /**
     * Saves new transfer progress and says whether the clone is still running.
     */
    public function recordProgress(CloneProgressData $progress): bool
    {
        if ($this->status !== GithubImportStatus::Cloning) {
            return false;
        }

        if ($this->hasNewProgress($progress)) {
            $this->progress_percent = $progress->percent;
            $this->progress_received = $progress->received;
            $this->saveAndAssert();
            $this->raise(new GithubImportChanged($this->id, $this->status));
        }

        return true;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this import failed because GitHub refused it.
     */
    public function wasRefusedByGithub(): bool
    {
        return $this->status === GithubImportStatus::Failed && $this->failure === self::GITHUB_REFUSED;
    }

    // ----------[ Getters ]----------

    public function asResource(): GithubImportResource
    {
        return GithubImportResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function assertRunning(): void
    {
        if ($this->status->hasEnded()) {
            throw GithubImportRefused::ended($this->id);
        }
    }

    /**
     * @throws GithubImportRefused
     */
    private function assertWaiting(): void
    {
        if ($this->status !== GithubImportStatus::Waiting) {
            throw GithubImportRefused::ended($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function setRepository(
        ActorReference $owner,
        string $repositoryId,
        string $fullName,
        string $exportId,
    ): void {
        $this->belongTo($owner);
        $this->repository_id = $repositoryId;
        $this->full_name = $fullName;
        $this->export_id = $exportId;
        $this->status = GithubImportStatus::Waiting;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRepository(Builder $query, string $repositoryId): void
    {
        $query->where('repository_id', $repositoryId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function pendingExports(Builder $query, array $ids): void
    {
        $query->whereIn('export_id', $ids)->where('status', '<>', GithubImportStatus::Cloned);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cloningWith(Builder $query, string $credentialDigest): void
    {
        $query->where('credential_digest', $credentialDigest)->where('status', GithubImportStatus::Cloning);
    }

    /**
     * The clone run the record belongs to.
     *
     * @return BelongsTo<RoutineRun, $this>
     */
    public function cloneRun(): BelongsTo
    {
        return $this->belongsTo(RoutineRun::class, 'clone_run_id');
    }

    private function hasNewProgress(CloneProgressData $progress): bool
    {
        return $this->progress_percent !== $progress->percent || $this->progress_received !== $progress->received;
    }
}
