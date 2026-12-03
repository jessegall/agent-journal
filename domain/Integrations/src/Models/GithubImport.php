<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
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
        return ['status' => GithubImportStatus::class];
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
        $this->assertGoing();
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
     */
    public function fail(string $failure): void
    {
        $this->assertGoing();
        $this->credential_digest = null;
        $this->failure = $failure;
        $this->status = GithubImportStatus::Failed;
        $this->saveAndAssert();
        $this->raise(new GithubImportChanged($this->id, $this->status));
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
    public function assertGoing(): void
    {
        if ($this->status->hasEnded()) {
            throw GithubImportRefused::ended($this->id);
        }
    }

    // ----------[ Queries ]----------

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
    protected function cloningWith(Builder $query, string $credentialDigest): void
    {
        $query->where('credential_digest', $credentialDigest)->where('status', GithubImportStatus::Cloning);
    }
}
