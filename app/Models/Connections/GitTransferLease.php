<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\GitReadRefused;
use App\Events\Connections\GitTransferLeaseChanged;
use App\Models\Projects\ProjectImport;
use App\Models\Support\JournalModel;
use App\Projects\Values\RepositoryBinding;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One import attempt's authority to read its repository through the owner's account: bound to the attempt, the host
 * it runs on, the account's generation and the exact repository, until its deadline or its revocation. The job proves
 * it holds the lease with a token only its bridge keeps; the journal keeps the token's digest.
 *
 * @property string $id
 * @property string $import_id
 * @property int $attempt
 * @property string $host_id
 * @property string $integration_account_id
 * @property int $account_generation
 * @property string $repository
 * @property string $token_digest
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_git_transfer_leases')]
final class GitTransferLease extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const int MINUTES = 15;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'account_generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Issues the attempt's lease and answers it with its token, which leaves the journal only toward the attempt's
     * clone; a redelivery of the attempt gets a new token, so an earlier job of it reads no more. A revoked lease is
     * never issued again.
     *
     * @return array{self, string}
     */
    public static function create(
        ProjectImport $import,
        RepositoryBinding $binding,
        int $accountGeneration,
        CarbonImmutable $now,
    ): array {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $existing = self::findOfAttempt($import->id, $import->attempt);

        if ($existing !== null) {
            return [
                $existing->rotate($token, $now),
                $token,
            ];
        }

        $lease = new self();
        $lease->setAttribute($lease->getKeyName(), $lease->newUniqueId());
        $lease->import_id = $import->id;
        $lease->attempt = $import->attempt;
        $lease->host_id = $import->host_id;
        $lease->integration_account_id = $binding->accountId;
        $lease->account_generation = $accountGeneration;
        $lease->repository = $import->repository;
        $lease->token_digest = hash('sha256', $token);
        $lease->expires_at = $now->addMinutes(self::MINUTES);

        $lease->saveAndAssert();
        $lease->raise(new GitTransferLeaseChanged($lease->id, $import->id, false));

        return [
            $lease,
            $token,
        ];
    }

    // ----------[ Mutations ]----------

    private function rotate(string $token, CarbonImmutable $now): self
    {
        $this->assertUnrevoked();

        $this->token_digest = hash('sha256', $token);
        $this->expires_at = $now->addMinutes(self::MINUTES);
        $this->saveAndAssert();
        $this->raise(new GitTransferLeaseChanged($this->id, $this->import_id, false));

        return $this;
    }

    /**
     * Ends the lease at once: a disconnect or a new attempt leaves the transfer no authority.
     */
    public function revoke(CarbonImmutable $now): void
    {
        if ($this->revoked_at !== null) {
            return;
        }

        $this->revoked_at = $now;
        $this->saveAndAssert();
        $this->raise(new GitTransferLeaseChanged($this->id, $this->import_id, true));
    }

    // ----------[ Asserts ]----------

    /**
     * @throws GitReadRefused when the lease was revoked
     */
    private function assertUnrevoked(): void
    {
        if ($this->revoked_at !== null) {
            throw GitReadRefused::leaseIssued();
        }
    }

    // ----------[ Queries ]----------

    /**
     * The lease of the import's attempt, if it has one.
     */
    public static function findOfAttempt(string $importId, int $attempt): self|null
    {
        return self::query()->ofAttempt($importId, $attempt)->first();
    }

    /**
     * The live lease its token proves; another lease's token, a revoked lease or a passed deadline reads nothing.
     */
    public static function findLive(string $leaseId, string $token, CarbonImmutable $now): self
    {
        return self::query()
            ->provenBy($leaseId, $token)
            ->liveAt($now)
            ->firstOr(GitReadRefused::throwing()->noLease());
    }

    /**
     * Whether the attempt's transfer may still publish: its lease was issued and is not revoked.
     */
    public static function isPublishingPermitted(string $importId, int $attempt): bool
    {
        return self::query()->ofAttempt($importId, $attempt)->unrevoked()->exists();
    }

    /**
     * @return list<self>
     */
    public static function findLiveOfAccount(string $accountId): array
    {
        return array_values(self::query()->ofAccount($accountId)->unrevoked()->limit(50)->get()->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAccount(Builder $query, string $accountId): void
    {
        $query->where('integration_account_id', $accountId);
    }

    /**
     * The lease its token proves.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function provenBy(Builder $query, string $leaseId, string $token): void
    {
        $query->whereKey($leaseId)->where('token_digest', hash('sha256', $token));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function liveAt(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', $now);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAttempt(Builder $query, string $importId, int $attempt): void
    {
        $query->where('import_id', $importId)->where('attempt', $attempt);
    }
}
