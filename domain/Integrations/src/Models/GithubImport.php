<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Data\CloneProgressData;
use App\Projects\Data\RepositoryImportData;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Events\GithubImportChanged;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resources\GithubImportResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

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
 * @property list<string>|null $failure_output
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
        return ['status' => GithubImportStatus::class, 'failure_output' => 'array'];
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
        $import->belongTo($owner);
        $import->repository_id = $repositoryId;
        $import->full_name = $fullName;
        $import->export_id = $exportId;
        $import->status = GithubImportStatus::Waiting;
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
        if ($this->status !== GithubImportStatus::Waiting) {
            throw GithubImportRefused::ended($this->id);
        }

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
        $this->assertGoing();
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
        $this->assertGoing();
        $this->credential_digest = null;
        $this->failure = $failure;
        $this->failure_output = $details;
        $this->status = GithubImportStatus::Failed;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
    }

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

    public function forProjects(): RepositoryImportData
    {
        return RepositoryImportData::from([
            'id' => $this->id,
            'repositoryId' => $this->repository_id,
            'fullName' => $this->full_name,
            'folder' => $this->export_id,
            'status' => $this->status->value,
            'failure' => $this->failure,
            'failureOutput' => $this->failure_output ?? [],
            'progress' => $this->progress_percent === null || $this->progress_received === null
                ? Optional::create()
                : CloneProgressData::from(['percent' => $this->progress_percent, 'received' => $this->progress_received]),
            'stopAddress' => $this->status->hasEnded()
                ? Optional::create()
                : route('integrations.github-cancel-import', ['import' => $this->id], false),
        ]);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function assertGoing(): void
    {
        if ($this->status->hasEnded()) {
            throw GithubImportRefused::ended($this->id);
        }
    }

    // ----------[ Queries ]----------

    public static function latestOf(ActorReference $owner): self|null
    {
        return self::query()->ownedBy($owner)->latest('id')->first();
    }

    public static function latestForRepository(ActorReference $owner, string $repositoryId): self|null
    {
        return self::query()->ownedBy($owner)->ofRepository($repositoryId)->latest('id')->lockForUpdate()->first();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function reservedExports(ActorReference $owner, array $ids): array
    {
        $exports = self::query()->ownedBy($owner)->pendingExports($ids)->pluck('export_id')->all();

        return array_values(array_unique($exports));
    }

    public static function lockOf(ActorReference $owner, string $importId): self
    {
        return self::query()->ownedBy($owner)->whereKey($importId)->lockForUpdate()->firstOrFail();
    }

    public static function lockOfAnyone(string $importId): self|null
    {
        return self::query()->acrossActors()->whereKey($importId)->lockForUpdate()->first();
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
