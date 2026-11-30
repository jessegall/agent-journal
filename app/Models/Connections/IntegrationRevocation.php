<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Integrations\Enums\RevocationStatus;
use App\Events\Connections\IntegrationRevocationChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The provider-side revocation of one sealed bundle of an account, queued before any remote call and kept under the
 * policy approved when it was queued, so a later policy never redirects it. While one is pending, its client takes no
 * new consent.
 *
 * @property string $id
 * @property string $account_id
 * @property string $application_id
 * @property string $secret_ref
 * @property int $generation
 * @property string $approved_policy_digest
 * @property RevocationStatus $status
 * @property int $tries
 * @property CarbonImmutable $due_at
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_revocations')]
final class IntegrationRevocation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    // The longest wait between two tries of a provider that does not answer.
    private const int WAIT_MINUTES_LIMIT = 60;

    private const int REASON_MAXIMUM = 500;

    private const int DUE_BATCH = 25;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'status' => RevocationStatus::class,
            'tries' => 'integer',
            'due_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Queues the revocation of one bundle of the account; queueing the same bundle again keeps the first.
     */
    public static function create(
        IntegrationAccount $account,
        string $secretRef,
        int $generation,
        string $approvedDigest,
        CarbonImmutable $now,
    ): self {
        $revocation = new self();
        $revocation->setAttribute($revocation->getKeyName(), $revocation->newUniqueId());
        $revocation->account_id = $account->id;
        $revocation->application_id = $account->application_id;
        $revocation->secret_ref = $secretRef;
        $revocation->generation = $generation;
        $revocation->approved_policy_digest = $approvedDigest;
        $revocation->status = RevocationStatus::Pending;
        $revocation->due_at = $now;

        if ($revocation->insertIfAbsent()) {
            $fact = new IntegrationRevocationChanged($revocation->id, $account->id, RevocationStatus::Pending);
            $revocation->raise($fact);
        }

        return self::findOfBundle($secretRef);
    }

    // ----------[ Mutations ]----------

    /**
     * The provider confirmed the bundle no longer works.
     */
    public function markRevoked(): void
    {
        $this->status = RevocationStatus::Revoked;
        $this->reason = null;
        $this->changed();
    }

    /**
     * The provider did not confirm it: the revocation stays pending and is tried again later, waiting longer each time.
     */
    public function postpone(string $reason, CarbonImmutable $now): void
    {
        $this->tries++;
        $this->reason = Str::limit($reason, self::REASON_MAXIMUM - 3);
        $this->due_at = $now->addMinutes(min(self::WAIT_MINUTES_LIMIT, 2 ** min($this->tries, 6)));
        $this->changed();
    }

    /**
     * The owner asks for the cleanup to be tried again now.
     */
    public function dueNow(CarbonImmutable $now): void
    {
        $this->due_at = $now;
        $this->changed();
    }

    // ----------[ Internals ]----------

    private function changed(): void
    {
        $this->saveAndAssert();
        $this->raise(new IntegrationRevocationChanged($this->id, $this->account_id, $this->status));
    }

    // ----------[ Queries ]----------

    public static function findOfBundle(string $secretRef): self
    {
        return self::query()->ofBundle($secretRef)->firstOrFail();
    }

    /**
     * The pending revocations whose time has come, oldest first, a bounded batch at a time.
     *
     * @return Collection<int, self>
     */
    public static function findDue(CarbonImmutable $now): Collection
    {
        return self::query()->pending()->dueBy($now)->oldestDueFirst()->limit(self::DUE_BATCH)->get();
    }

    /**
     * @return Collection<int, self>
     */
    public static function findPendingOfAccount(string $accountId): Collection
    {
        return self::query()->pending()->ofAccount($accountId)->oldestFirst()->limit(self::DUE_BATCH)->get();
    }

    public static function countPending(): int
    {
        return self::query()->pending()->count();
    }

    public static function hasPendingOfAccount(string $accountId): bool
    {
        return self::query()->pending()->ofAccount($accountId)->exists();
    }

    /**
     * Whether a cleanup at the application's client is still open, which keeps the client from new consent.
     */
    public static function hasPendingOfApplication(string $applicationId): bool
    {
        return self::query()->pending()->ofApplication($applicationId)->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueBy(Builder $query, CarbonImmutable $now): void
    {
        $query->where('due_at', '<=', $now);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestDueFirst(Builder $query): void
    {
        $query->orderBy('due_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofApplication(Builder $query, string $applicationId): void
    {
        $query->where('application_id', $applicationId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofBundle(Builder $query, string $secretRef): void
    {
        $query->where('secret_ref', $secretRef);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', RevocationStatus::Pending->value);
    }
}
