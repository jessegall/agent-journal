<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Events\Connections\IntegrationAccountChanged;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
 * @property-read ActorReference $owner_reference
 *
 * @mixin \Eloquent
 */
#[Table('integration_accounts')]
final class IntegrationAccount extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const int PAGE_LIMIT = 25;

    /**
     * @return array<string, string>
     *
     * @column grants list<string>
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
    public static function create(
        ActorReference $owner,
        IntegrationApplication $application,
        ExternalAuthorization $authorization,
        string $label,
        array $grants,
        string $secretRef,
    ): self {
        $account = self::findLockedOfSubject($owner, $application, $authorization) ?? new self();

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
        $this->assertGeneration($generation);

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
     * Claims the renewal of the account's current generation for one caller; the caller holds the row locked, so only
     * one claim is made, and a claim whose deadline passed may be taken over. Answers whether this caller holds it.
     */
    public function claimRefresh(string $claimId, CarbonImmutable $now, CarbonImmutable $deadline): bool
    {
        $isExpired = $this->claim_deadline !== null && $this->claim_deadline->isBefore($now);
        $isFree = $this->refresh_claim === null || $isExpired;

        if ($this->status !== IntegrationAccountStatus::Active || ! $isFree) {
            return false;
        }

        $this->refresh_claim = $claimId;
        $this->claim_deadline = $deadline;
        $this->changeTo($this->status);

        return true;
    }

    /**
     * Publishes the renewed grant under the next generation, only for the claim that is still the account's and only
     * while the account is still active; a disconnect in between wins. The caller holds the row locked.
     */
    public function publishRefresh(
        string $claimId,
        string $secretRef,
        CarbonImmutable $expiresAt,
    ): bool {
        if ($this->refresh_claim !== $claimId || $this->status !== IntegrationAccountStatus::Active) {
            return false;
        }

        $this->generation++;
        $this->secret_ref = $secretRef;
        $this->expires_at = $expiresAt;
        $this->refresh_claim = null;
        $this->claim_deadline = null;
        $this->changeTo($this->status);

        return true;
    }

    /**
     * Lets go of a renewal claim that failed for a passing reason, so the next borrower tries again.
     */
    public function releaseRefresh(string $claimId): void
    {
        if ($this->refresh_claim !== $claimId) {
            return;
        }

        $this->refresh_claim = null;
        $this->claim_deadline = null;
        $this->changeTo($this->status);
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

    /**
     * The reference of the account's sealed grant; an account without one has nothing to lend.
     */
    public function grantRef(): string
    {
        $this->assertHasGrant();

        return (string) $this->secret_ref;
    }

    /**
     * The owner's own account; another owner's account is not found.
     */
    public static function findOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()->whereKey($id)->ofOwner($owner)->firstOrFail();
    }

    /**
     * The owner's own account, locked for a change; another owner's account is not found.
     */
    public static function findLockedOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()->whereKey($id)->ofOwner($owner)->lockForUpdate()->firstOrFail();
    }

    /**
     * The owner's accounts, oldest first by creation and id, a page of 25 at a time; another owner's never show.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findPageOf(ActorReference $owner, string|null $cursor): CursorPaginator
    {
        return self::query()->ofOwner($owner)->oldestFirst()->cursorPaginate(self::PAGE_LIMIT, cursor: $cursor);
    }

    /**
     * The account, locked for a change in the caller's transaction.
     */
    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<ActorReference, never>
     */
    protected function ownerReference(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->owner_type, $this->owner_id));
    }

    // ----------[ Asserts ]----------

    /**
     * @throws IntegrationAttemptRefused when the owner saw another generation
     */
    private function assertGeneration(int $generation): void
    {
        if ($this->generation !== $generation) {
            throw IntegrationAttemptRefused::staleGeneration($generation, $this->generation);
        }
    }

    /**
     * @throws IntegrationRefreshPending when the account holds no sealed grant
     */
    private function assertHasGrant(): void
    {
        if ($this->secret_ref === null) {
            throw IntegrationRefreshPending::notUsable();
        }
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

    // ----------[ Queries ]----------

    /**
     * The owner's account at the application for the grant family's subject, locked, if there is one.
     */
    public static function findLockedOfSubject(
        ActorReference $owner,
        IntegrationApplication $application,
        ExternalAuthorization $authorization,
    ): self|null {
        return self::query()
            ->ofOwner($owner)
            ->ofSubject($application->id, $authorization->tenant_key, $authorization->subject_id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * The accounts whose renewal claim passed its deadline, a bounded batch at a time.
     *
     * @return Collection<int, self>
     */
    public static function findWithExpiredClaim(CarbonImmutable $now): Collection
    {
        return self::query()->withClaimExpiredAt($now)->limit(25)->get();
    }

    public static function countInStatus(IntegrationAccountStatus $status): int
    {
        return self::query()->inStatus($status)->count();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withClaimExpiredAt(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNotNull('refresh_claim')->where('claim_deadline', '<', $now);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStatus(Builder $query, IntegrationAccountStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOwner(Builder $query, ActorReference $owner): void
    {
        $query->where('owner_type', $owner->type)->where('owner_id', $owner->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSubject(Builder $query, string $applicationId, string $tenant, string $subject): void
    {
        $query->where('application_id', $applicationId)->where('tenant_key', $tenant)->where('subject_id', $subject);
    }
}
