<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Data\CloneProgressData;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Domain\Integrations\Data\GithubCloneOutputData;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Events\GithubImportChanged;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resources\GithubImportResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cloning a repository the owner picked into a new project: the repository, the managed project folder it is cloned
 * into, and while it clones, the digest of the one-clone credential the relay admits.
 *
 * @property string $id
 * @property string $repository_id
 * @property string $full_name
 * @property string $export_id
 * @property GithubImportStatus $status
 * @property string|null $credential_digest
 * @property string|null $failure
 * @property GithubCloneOutputData|null $failure_output
 * @property int|null $progress_percent
 * @property string|null $progress_received
 */
final class GithubImport extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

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

        if ($this->progress_percent !== $progress->percent || $this->progress_received !== $progress->received) {
            $this->progress_percent = $progress->percent;
            $this->progress_received = $progress->received;
            $this->saveAndAssert();
            $this->raise(new GithubImportChanged($this->id, $this->status));
        }

        return true;
    }

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    public static function findLatestOf(ActorReference $owner): self|null
    {
        return self::query()->ownedBy($owner)->newestFirst()->first();
    }

    public static function findLatestForRepository(ActorReference $owner, string $repositoryId): self|null
    {
        return self::query()->ownedBy($owner)->ofRepository($repositoryId)->newestFirst()->locked()->first();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveReservedExports(ActorReference $owner, array $ids): array
    {
        $exports = self::query()->ownedBy($owner)->pendingExports($ids)->pluck('export_id')->all();

        $unique = array_unique($exports);

        return array_values($unique);
    }

    public static function findLockedOf(ActorReference $owner, string $importId): self
    {
        return self::query()->ownedBy($owner)->whereKey($importId)->locked()->firstOrFail();
    }

    public static function findLockedOfAnyone(string $importId): self|null
    {
        return self::query()->acrossActors()->whereKey($importId)->locked()->first();
    }

    public static function findOfAnyone(string $importId): self|null
    {
        return self::query()->acrossActors()->whereKey($importId)->first();
    }

    /**
     * The clone running with the credential of this digest, whoever asked for it.
     */
    public static function findCloningByDigest(string $credentialDigest): self|null
    {
        return self::query()->acrossActors()->cloningWith($credentialDigest)->first();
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
    protected function locked(Builder $query): void
    {
        $query->lockForUpdate();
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
}
