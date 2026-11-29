<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Exceptions\GitReadRefused;
use App\Events\Connections\GitTransferLeaseChanged;
use App\Models\Projects\ProjectImport;
use App\Models\Support\JournalModel;
use App\Projects\Values\RepositoryBinding;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;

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
     * Issues the attempt's lease once and answers its token, which leaves the journal only toward the job's bridge.
     */
    public static function issue(
        ProjectImport $import,
        RepositoryBinding $binding,
        int $accountGeneration,
        CarbonImmutable $now,
    ): string {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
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

        if (! $lease->insertIfAbsent()) {
            throw GitReadRefused::leaseIssued();
        }

        $lease->raise(new GitTransferLeaseChanged($lease->id, $import->id, false));

        return $token;
    }

    // ----------[ Mutations ]----------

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

    // ----------[ Queries ]----------

    /**
     * The live lease the token proves, for the attempt and host it names; anything else reads nothing.
     */
    public static function findLive(string $token, string $hostId, CarbonImmutable $now): self
    {
        return self::query()
            ->where('token_digest', hash('sha256', $token))
            ->where('host_id', $hostId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', $now)
            ->firstOr(fn () => throw GitReadRefused::noLease());
    }

    /**
     * @return list<self>
     */
    public static function liveOfAccount(string $accountId): array
    {
        return array_values(self::query()
            ->where('integration_account_id', $accountId)
            ->whereNull('revoked_at')
            ->limit(50)
            ->get()
            ->all());
    }
}
