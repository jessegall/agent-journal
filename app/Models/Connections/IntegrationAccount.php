<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Events\Connections\IntegrationAccountChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * An owner's connected provider account, keyed by its application, tenant and immutable subject, never by its label.
 * Each new grant raises its generation, and a change names the generation it expects, so a stale change never
 * touches a newer grant. It keeps only a reference to its sealed credentials.
 *
 * @property string $id
 * @property string $owner_type
 * @property string $owner_id
 * @property string $application_id
 * @property string $external_authorization_id
 * @property string $subject_id
 * @property string $tenant_key
 * @property string $label
 * @property list<string> $grants
 * @property IntegrationAccountStatus $status
 * @property int $generation
 * @property string|null $secret_ref
 * @property CarbonImmutable|null $expires_at
 * @property string|null $refresh_claim
 * @property CarbonImmutable|null $claim_deadline
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_accounts')]
final class IntegrationAccount extends JournalModel implements ReadableModel
{
    use BoundedReads;

    public const int PAGE_LIMIT = 25;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grants' => 'array',
            'status' => IntegrationAccountStatus::class,
            'generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'claim_deadline' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Attaches a verified grant to the owner's account for its subject: a new account, or the next generation of the
     * one the owner has there.
     *
     * @param  list<string>  $grants
     */
    public static function attach(
        ActorReference $owner,
        IntegrationApplication $application,
        ExternalAuthorization $authorization,
        string $label,
        array $grants,
        string $secretRef,
    ): self {
        $account = self::query()
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->where('application_id', $application->id)
            ->where('tenant_key', $authorization->tenant_key)
            ->where('subject_id', $authorization->subject_id)
            ->lockForUpdate()
            ->first();
        $account ??= new self();

        $account->owner_type = $owner->type;
        $account->owner_id = $owner->id;
        $account->application_id = $application->id;
        $account->external_authorization_id = $authorization->id;
        $account->subject_id = $authorization->subject_id;
        $account->tenant_key = $authorization->tenant_key;
        $account->label = $label;
        $account->grants = $grants;
        $account->secret_ref = $secretRef;
        $account->generation = $account->exists ? $account->generation + 1 : 1;
        $account->reason = null;
        $account->changeTo(IntegrationAccountStatus::Active);

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Stops every new use of the account at once, for the generation the owner saw; its remote cleanup follows.
     */
    public function disconnect(int $generation): void
    {
        if ($this->generation !== $generation) {
            throw IntegrationAttemptRefused::staleGeneration($generation, $this->generation);
        }

        if ($this->status->isUsable()) {
            $this->changeTo(IntegrationAccountStatus::Disconnecting);
        }
    }

    /**
     * Ends a disconnect once the provider confirmed every queued revocation of the account; until then it stays
     * disconnecting, with its cleanup visible.
     */
    public function finishDisconnect(): void
    {
        $isCleanedUp = ! IntegrationRevocation::hasPendingOfAccount($this->id);

        if ($this->status === IntegrationAccountStatus::Disconnecting && $isCleanedUp) {
            $this->changeTo(IntegrationAccountStatus::Disconnected);
        }
    }

    /**
     * Claims the refresh of the account's current generation for one caller, in a conditional update only one caller
     * can win; a claim whose deadline passed may be taken over.
     */
    public function claimRefresh(string $claimId, CarbonImmutable $now, CarbonImmutable $deadline): bool
    {
        $claimed = self::query()
            ->whereKey($this->id)
            ->where('generation', $this->generation)
            ->where('status', IntegrationAccountStatus::Active->value)
            ->where(fn ($query) => $query->whereNull('refresh_claim')->orWhere('claim_deadline', '<', $now))
            ->update(['refresh_claim' => $claimId, 'claim_deadline' => $deadline, 'updated_at' => $now]);

        $this->refresh();

        if ($claimed === 1) {
            $this->raise(new IntegrationAccountChanged($this->id, $this->owner_id, $this->status));
        }

        return $claimed === 1;
    }

    /**
     * Publishes the renewed grant under the next generation, only for the claim that is still the account's and only
     * while the account is still active; a disconnect in between wins.
     */
    public function publishRefresh(
        string $claimId,
        string $secretRef,
        CarbonImmutable $expiresAt,
        CarbonImmutable $now,
    ): bool
    {
        $published = self::query()
            ->whereKey($this->id)
            ->where('generation', $this->generation)
            ->where('refresh_claim', $claimId)
            ->where('status', IntegrationAccountStatus::Active->value)
            ->update([
                'generation' => $this->generation + 1,
                'secret_ref' => $secretRef,
                'expires_at' => $expiresAt,
                'refresh_claim' => null,
                'claim_deadline' => null,
                'updated_at' => $now,
            ]);

        $this->refresh();

        if ($published === 1) {
            $this->raise(new IntegrationAccountChanged($this->id, $this->owner_id, $this->status));
        }

        return $published === 1;
    }

    /**
     * Lets go of a refresh claim that failed for a passing reason, so the next borrower tries again.
     */
    public function releaseRefresh(string $claimId): void
    {
        self::query()
            ->whereKey($this->id)
            ->where('refresh_claim', $claimId)
            ->update(['refresh_claim' => null, 'claim_deadline' => null]);
        $this->refresh();
        $this->raise(new IntegrationAccountChanged($this->id, $this->owner_id, $this->status));
    }

    /**
     * The provider will not renew the grant: the account stops being used until its owner connects it again.
     */
    public function requireReconnect(string $reason): void
    {
        if ($this->status !== IntegrationAccountStatus::Active) {
            return;
        }

        $this->reason = Str::limit($reason, 497);
        $this->refresh_claim = null;
        $this->claim_deadline = null;
        $this->changeTo(IntegrationAccountStatus::ReconnectRequired);
    }

    // ----------[ Queries ]----------

    public function ownerReference(): ActorReference
    {
        return ActorReference::fromStored($this->owner_type, $this->owner_id);
    }

    /**
     * The reference of the account's sealed grant; an account without one has nothing to lend.
     */
    public function grantRef(): string
    {
        return $this->secret_ref ?? throw IntegrationRefreshPending::notUsable();
    }

    /**
     * The owner's own account; another owner's account is not found.
     */
    public static function findOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()
            ->whereKey($id)
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->firstOrFail();
    }


    /**
     * The owner's own account, locked for a change; another owner's account is not found.
     */
    public static function findLockedOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()
            ->whereKey($id)
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * The owner's accounts, oldest first by creation and id, a page of 25 at a time; another owner's never show.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findPageOf(ActorReference $owner, string|null $cursor): CursorPaginator
    {
        return self::query()
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->cursorPaginate(self::PAGE_LIMIT, cursor: $cursor);
    }

    /**
     * The accounts whose renewal claim passed its deadline, a bounded batch at a time.
     *
     * @return Collection<int, self>
     */
    public static function withExpiredClaim(CarbonImmutable $now): Collection
    {
        return self::query()->whereNotNull('refresh_claim')->where('claim_deadline', '<', $now)->limit(25)->get();
    }

    public static function countIn(IntegrationAccountStatus $status): int
    {
        return self::query()->where('status', $status->value)->count();
    }

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Internals ]----------

    /**
     * Saves the change and says so once the save commits.
     */
    private function changeTo(IntegrationAccountStatus $status): void
    {
        $this->status = $status;
        $this->saveAndAssert();
        $this->raise(new IntegrationAccountChanged($this->id, $this->owner_id, $status));
    }
}
