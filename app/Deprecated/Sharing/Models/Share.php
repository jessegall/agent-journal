<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Access\Grants\Concerns\KeepsGrant;
use App\Deprecated\Access\Grants\Contracts\KeptGrant;
use App\Deprecated\Access\Grants\Dtos\Approval;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\FindsForUpdate;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectOrGlobalMembership;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Concerns\BelongsToOneRoot;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Events\ShareActivated;
use App\Deprecated\Sharing\Events\ShareCreated;
use App\Deprecated\Sharing\Events\ShareExpired;
use App\Deprecated\Sharing\Events\ShareFailed;
use App\Deprecated\Sharing\Events\SharePruned;
use App\Deprecated\Sharing\Events\ShareRequested;
use App\Deprecated\Sharing\Events\ShareRetried;
use App\Deprecated\Sharing\Events\ShareRevoked;
use App\Deprecated\Sharing\Events\ShareScopeChanged;
use App\Deprecated\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Deprecated\Sharing\Exceptions\ShareRetryRefused;
use App\Deprecated\Sharing\Models\Concerns\Api\ShareRelationApi;
use App\Deprecated\Sharing\Resources\ShareResource;
use App\Deprecated\Sharing\Support\Share\ShareGrant;
use App\Deprecated\Sharing\Support\Share\ShareToken;
use App\Deprecated\Sharing\Support\ShareFact;
use App\Deprecated\Sharing\Support\ShareListSelection;
use App\Deprecated\Sharing\Support\ShareProposal;
use App\Deprecated\Sharing\Support\ShareProposalStatus;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareMember;
use App\Deprecated\Sharing\Models\ShareAudit;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $number_group_id
 * @property int $number
 * @property ShareStatus $status
 * @property string $root_type
 * @property string $root_id
 * @property string|null $owner_user_id
 * @property string|null $requester_type
 * @property string|null $requester_id
 * @property string|null $share_gateway_configuration_id
 * @property int|null $configuration_version
 * @property int $scope_version
 * @property string|null $token_digest
 * @property string|null $token_ciphertext
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $terminal_at
 * @property int $pruned_allowed_reads
 * @property int $pruned_denied_reads
 * @property int $pruned_lifecycle_rows
 * @property CarbonImmutable|null $last_pruned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $approved_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareAudit> $audits
 * @property-read int|null $audits_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareAudit> $auditsPastRetention
 * @property-read int|null $audits_past_retention_count
 * @property-read ShareGatewayConfiguration|null $enabledShareGatewayConfiguration
 * @property-read ShareFact $fact
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShareMember> $members
 * @property-read int|null $members_count
 * @property-read NumberGroup $numberGroup
 * @property-read Project|null $project
 * @property-read ShareProposalStatus $proposal_status
 * @property-read RecordMetadata $record_metadata
 * @property-read RecordIdentity $root
 * @property-read ShareGatewayConfiguration|null $shareGatewayConfiguration
 * @property-read ShareSummary $summary
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Hidden(['token_digest', 'token_ciphertext'])]
final class Share extends JournalModel implements KeptGrant, Numbered, ProjectOwned, RootModel
{
    use BelongsToOneRoot;
    use FindsForUpdate;
    use HasNumber;
    use KeepsGrant;
    use Linkable;
    use OrdersById;
    use ProjectOrGlobalMembership;
    use ShareRelationApi;

    /**
     * The most live, unexpired shares an installation holds at once.
     */
    public const int LIVE_LIMIT = 100;

    /**
     * The most shares one expiry run ends.
     */
    public const int EXPIRY_BATCH = 100;

    /**
     * The scope version of a grant's first approved member list; a proposal has none yet, at 0.
     */
    public const int FIRST_SCOPE_VERSION = 1;

    /**
     * The most unexpired proposals the installation holds at once.
     */
    public const int PROPOSED_LIMIT = 100;

    /**
     * How long a proposal waits for the owner before it expires.
     */
    public const int PROPOSAL_DAYS = 7;

    /**
     * The most shares one page of the share list shows.
     */
    public const int LIST_PAGE_SIZE = 25;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShareStatus::class,
            'configuration_version' => 'integer',
            'scope_version' => 'integer',
            'token_ciphertext' => 'encrypted',
            'expires_at' => 'immutable_datetime',
            'terminal_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
            'pruned_allowed_reads' => 'integer',
            'pruned_denied_reads' => 'integer',
            'pruned_lifecycle_rows' => 'integer',
            'last_pruned_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A share of the root, of the root's owner, until its expiry. From an agent's request it is a proposal with no
     * token and no gateway, kept until the owner approves it or it expires; from the owner's grant it holds a new token
     * under a gateway configuration at its first scope version, waiting for its gateway.
     */
    public static function create(
        RecordIdentity $root,
        ProjectOwner $rootOwner,
        CarbonImmutable $expiresAt,
        ShareProposal|ShareGrant $origin,
    ): self {
        if (self::isShareProposal($origin)) {
            $share = self::forRoot($root, $rootOwner, ShareStatus::Proposed, $expiresAt);
            $share->recordProposal($origin);
            $share->raise(new ShareRequested($share->fact));

            return $share;
        }

        $share = self::storeGrant($root, $rootOwner, $expiresAt, $origin);
        $share->raise(new ShareCreated($share->fact));

        return $share;
    }

    // ----------[ Mutations ]----------

    /**
     * Turns the proposal into the owner's grant under a gateway configuration with a new token, at its first scope
     * version and with its own deadline, waiting for its gateway.
     */
    public function approveAs(
        string $ownerUserId,
        ShareGatewayConfiguration $configuration,
        ShareToken $token,
        CarbonImmutable $expiresAt,
    ): void {
        $this->status = ShareStatus::Pending;
        $this->expires_at = $expiresAt;
        $this->setGrant($ownerUserId, $configuration->id, $configuration->configuration_version, $token);
        $this->saveAndAssert();
        $this->raise(new ShareCreated($this->fact));
    }

    /**
     * Revokes a live share or dismisses a proposal once and raises that fact; false, with nothing changed, when it had
     * already ended. Its digest stays, so a read with the old token is refused.
     */
    public function revoke(): bool
    {
        if ($this->grantDriver()->hasEnded($this)) {
            return false;
        }

        $endedAt = $this->endAt(ShareStatus::Revoked);
        $this->raise(new ShareRevoked($this->factAt($endedAt)));

        return true;
    }

    /**
     * Ends the share as expired once its deadline passed and raises that fact; false, with nothing changed, when it
     * had already ended.
     */
    public function expire(): bool
    {
        if ($this->grantDriver()->hasEnded($this)) {
            return false;
        }

        $endedAt = $this->endAt(ShareStatus::Expired);
        $this->raise(new ShareExpired($this->factAt($endedAt)));

        return true;
    }

    /**
     * Moves the share to its next scope version, whose members are approved next; earlier members stop counting.
     */
    public function advanceScope(): void
    {
        $this->scope_version++;
        $this->saveAndAssert();
        $this->raise(new ShareScopeChanged($this->fact));
    }

    /**
     * Puts a pending or failed share back to waiting for its gateway, keeping its token and deadline.
     *
     * @throws ShareRetryRefused when the share may not be retried or its deadline passed
     */
    public function retryOpening(): void
    {
        $this->assertRetryable();

        $this->status = ShareStatus::Pending;
        $this->save();
        $this->raise(new ShareRetried($this->factAt(CarbonImmutable::now())));
    }

    /**
     * Keeps the count of the audit rows pruning removed, and when it last pruned, so the share's history stays
     * counted after its details are gone.
     */
    public function countPruned(int $allowedReads, int $refusedReads, int $lifecycleRecords, CarbonImmutable $at): void
    {
        $this->pruned_allowed_reads += $allowedReads;
        $this->pruned_denied_reads += $refusedReads;
        $this->pruned_lifecycle_rows += $lifecycleRecords;
        $this->last_pruned_at = $at;
        $this->save();
        $this->raise(new SharePruned($this->id, $at));
    }

    /**
     * Its gateway serves it now.
     */
    public function activate(): void
    {
        $this->status = ShareStatus::Active;
        $this->saveAndAssert();
        $this->raise(new ShareActivated($this->fact));
    }

    /**
     * Its gateway could not open; the owner may retry before the deadline.
     */
    public function failActivation(): void
    {
        $this->status = ShareStatus::Failed;
        $this->saveAndAssert();
        $this->raise(new ShareFailed($this->fact));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the share is a proposal still open: proposed and not past its deadline.
     */
    public function isProposedNow(): bool
    {
        return $this->status === ShareStatus::Proposed && $this->expires_at->isFuture();
    }

    /**
     * Whether a public read may proceed: the share is active and its deadline has not passed, whatever the state
     * column has caught up with.
     */
    public function isReadableNow(): bool
    {
        return $this->status === ShareStatus::Active && $this->expires_at->isFuture();
    }

    /**
     * Whether the share is still a proposal waiting for its owner's approval.
     */
    public function isProposal(): bool
    {
        return $this->status === ShareStatus::Proposed;
    }

    /**
     * Whether one of these users granted the share; a proposal was granted by nobody.
     *
     * @param  string|list<string>  ...$userIds
     */
    public function isGrantedByOneOf(array|string ...$userIds): bool
    {
        $flatUserIds = IdList::flatten($userIds);

        return $this->owner_user_id !== null && in_array($this->owner_user_id, $flatUserIds, true);
    }

    /**
     * Whether a member approved under the current scope joins the source to the target over a link that still exists.
     */
    public function isApprovedOverLiveLink(RecordIdentity $source, RecordIdentity $target): bool
    {
        return $this->currentMembers()->fromSource($source)->targeting($target)->has('link')->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareResource
    {
        return ShareResource::from($this);
    }

    /**
     * The owner's approval of the share: who approved it, its root and when; none for a proposal nobody approved yet.
     *
     * @return Option<Approval>
     */
    public function approval(): Option
    {
        if ($this->owner_user_id === null) {
            return None::create();
        }

        if ($this->approved_at === null) {
            return None::create();
        }

        $approver = ActorReference::forUser($this->owner_user_id);

        return new Some(new Approval($approver, $this->root, $this->approved_at));
    }

    /**
     * The share's deadline, after which its approval no longer holds.
     *
     * @return Option<CarbonImmutable>
     */
    public function grantExpiresAt(): Option
    {
        return new Some($this->expires_at);
    }

    /**
     * When the share was revoked or expired; none while it has not ended.
     *
     * @return Option<CarbonImmutable>
     */
    public function grantEndedAt(): Option
    {
        return Option::fromValue($this->terminal_at);
    }

    /**
     * The public address of the share while it is active and unexpired; nothing for a proposal or an ended share.
     *
     * @return Option<string>
     */
    public function ownerUrl(ShareGatewayConfiguration $configuration): Option
    {
        if ($this->hasNoReadableToken()) {
            return None::create();
        }

        return Option::fromValue($configuration->shareUrl($this->token_ciphertext));
    }

    /**
     * The id of the gateway configuration the owner's grant is served under; reading it on a proposal, which has no
     * gateway yet, fails.
     *
     * @throws ShareGatewayUnavailable
     */
    public function gatewayConfigurationId(): string
    {
        $this->assertHasGateway();

        return $this->share_gateway_configuration_id;
    }

    /**
     * The members approved under the share's current scope, oldest first.
     *
     * @return Collection<int, ShareMember>
     */
    public function approvedMembers(): Collection
    {
        return $this->currentMembers()->oldestFirst()->get();
    }

    /**
     * The links of the members approved under the share's current scope.
     *
     * @return list<string>
     */
    public function approvedLinkIds(): array
    {
        $ids = array_map(strval(...), $this->currentMembers()->pluck('link_id')->all());

        return array_values($ids);
    }

    /**
     * The targets the approved members reach from the source, grouped by type.
     *
     * @return array<string, list<RecordIdentity>>
     */
    public function approvedTargetsFrom(RecordIdentity $source): array
    {
        $grouped = [];

        foreach ($this->currentMembers()->fromSource($source)->get(['target_type', 'target_id']) as $member) {
            $grouped[$member->target_type][] = $member->target;
        }

        return $grouped;
    }

    /**
     * One page of the share's audit, newest first, after the named row, with one row more than the page holds when
     * another page follows.
     *
     * @return Collection<int, ShareAudit>
     */
    public function auditPage(string|null $after, int $records): Collection
    {
        $limit = $records + 1;
        $audits = $this->audits()->newestFirst()->olderThanWhenNamed($after)->limit($limit)->get();

        return $audits->values();
    }

    // ----------[ Accessors ]----------

    /**
     * What a lifecycle event notifies about the share as it stands now.
     *
     * @return Attribute<ShareFact, never>
     */
    protected function fact(): Attribute
    {
        return Accessor::get(fn () => $this->factAt(CarbonImmutable::now()));
    }

    /**
     * What the owner learns of the share: its id, number and state, never its token.
     *
     * @return Attribute<ShareSummary, never>
     */
    protected function summary(): Attribute
    {
        return Accessor::get(fn () => new ShareSummary($this->id, $this->number, $this->status));
    }

    /**
     * What the requesting agent learns of its proposal: its number and state, nothing more.
     *
     * @return Attribute<ShareProposalStatus, never>
     */
    protected function proposalStatus(): Attribute
    {
        return Accessor::get(fn () => new ShareProposalStatus($this->number, $this->status));
    }

    /**
     * @return Attribute<RecordIdentity, never>
     */
    protected function root(): Attribute
    {
        return Accessor::get(fn () => new RecordIdentity($this->root_type, $this->root_id));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ShareMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ShareMember::class);
    }

    /**
     * @return HasMany<ShareMember, $this>
     */
    private function currentMembers(): HasMany
    {
        return $this->members()->ofScopeVersion($this->scope_version)->stillApproved();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a retry of a share whose state allows none, or that has expired.
     *
     * @throws ShareRetryRefused
     */
    private function assertRetryable(): void
    {
        if (! $this->expires_at->isFuture()) {
            throw ShareRetryRefused::for($this->id, ShareStatus::Expired);
        }

        if (! $this->status->canRetry()) {
            throw ShareRetryRefused::for($this->id, $this->status);
        }
    }

    /**
     * Refuses a share proposed with no gateway configuration.
     *
     * @phpstan-assert !null $this->share_gateway_configuration_id
     *
     * @throws ShareGatewayUnavailable
     */
    private function assertHasGateway(): void
    {
        if ($this->share_gateway_configuration_id === null) {
            throw ShareGatewayUnavailable::forProposal($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function recordProposal(ShareProposal $origin): void
    {
        $this->requester_type = $origin->requester->type;
        $this->requester_id = $origin->requester->id;
        $this->saveAndAssert();
    }

    private static function storeGrant(
        RecordIdentity $root,
        ProjectOwner $owner,
        CarbonImmutable $expiresAt,
        ShareGrant $grant,
    ): self {
        $share = self::forRoot($root, $owner, ShareStatus::Pending, $expiresAt);
        $share->setGrant($grant->ownerUserId, $grant->configurationId, $grant->configurationVersion, $grant->token);
        $share->saveAndAssert();

        return $share;
    }

    private function endAt(ShareStatus $terminal): CarbonImmutable
    {
        $endedAt = CarbonImmutable::now();
        $this->setTerminalAt($terminal, $endedAt);
        $this->saveAndAssert();

        return $endedAt;
    }

    private static function forRoot(
        RecordIdentity $root,
        ProjectOwner $owner,
        ShareStatus $status,
        CarbonImmutable $expiresAt,
    ): self {
        $share = new self();
        $share->assignOwner($owner);
        $share->status = $status;
        $share->root_type = $root->type;
        $share->root_id = $root->id;
        $share->scope_version = 0;
        $share->expires_at = $expiresAt;

        return $share;
    }

    private function setGrant(
        string $ownerUserId,
        string $configurationId,
        int $configurationVersion,
        ShareToken $token,
    ): void {
        $this->owner_user_id = $ownerUserId;
        $this->approved_at = CarbonImmutable::now();
        $this->scope_version = self::FIRST_SCOPE_VERSION;
        $this->share_gateway_configuration_id = $configurationId;
        $this->configuration_version = $configurationVersion;
        $this->token_digest = $token->digest;
        $this->token_ciphertext = $token->token;
    }

    private function setTerminalAt(ShareStatus $terminal, CarbonImmutable $endedAt): void
    {
        $this->status = $terminal;
        $this->terminal_at = $endedAt;
        $this->token_ciphertext = null;
    }

    // ----------[ Scopes ]----------

    /**
     * A batch of the shares holding audit rows past their retention, one more than a prune takes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingAuditsPastRetention(Builder $query): void
    {
        $limit = ShareAudit::PRUNE_BATCH + 1;

        $query->whereHas('auditsPastRetention')->oldestFirst()->limit($limit);
    }

    /**
     * The shares with a member still approved on the link.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withMemberOnLink(Builder $query, string $linkId): void
    {
        $query->whereHas('members', static fn (Builder $member) => $member->onLinks($linkId)->stillApproved());
    }

    /**
     * The live shares in which a member approved under the current scope targets the record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function approvingMember(Builder $query, RecordIdentity $record): void
    {
        $query->liveNow()->whereHas('members', static fn (Builder $member) => $member->targeting($record)->stillApproved()
            ->whereColumn('share_members.scope_version', 'shares.scope_version'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillOpen(Builder $query): void
    {
        $query->whereIn('status', array_map(fn (ShareStatus $status) => $status->value, ShareStatus::liveStates()));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingGateway(Builder $query): void
    {
        $query->whereIn(
            'status',
            [ShareStatus::Pending->value, ShareStatus::Failed->value],
        )->where('expires_at', '>', CarbonImmutable::now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inState(Builder $query, ShareStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRootType(Builder $query, string $type): void
    {
        $query->where('root_type', $type);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expiringBefore(Builder $query, CarbonImmutable $deadline): void
    {
        $query->where('expires_at', '<', $deadline);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string $id): void
    {
        $query->where('id', '<', $id);
    }

    /**
     * The shares past their deadline, oldest first: one more than an expiry run ends, so it knows whether more wait.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function expiryBatch(Builder $query): void
    {
        $query->pastDeadline()->oldestFirst()->limit(self::EXPIRY_BATCH + 1);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastDeadline(Builder $query): void
    {
        $open = [
            ShareStatus::Proposed,
            ...ShareStatus::liveStates(),
        ];

        $openValues = array_map(fn (ShareStatus $status) => $status->value, $open);

        $query->whereIn('status', $openValues)->where('expires_at', '<=', CarbonImmutable::now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function servedBy(Builder $query, string $configurationId): void
    {
        $query->where('share_gateway_configuration_id', $configurationId);
    }

    /**
     * The open shares the gateway configuration serves, oldest first, as many as can be live at once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dependingOn(Builder $query, string $configurationId): void
    {
        $query->servedBy($configurationId)->stillOpen()->oldestFirst()->limit(self::LIVE_LIMIT);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function proposedNow(Builder $query): void
    {
        $query->where('status', ShareStatus::Proposed->value)->where('expires_at', '>', CarbonImmutable::now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function requestedBy(Builder $query, ActorReference $requester): void
    {
        $query->where('requester_type', $requester->type)->where('requester_id', $requester->id);
    }

    /**
     * The requester's newest proposals, whatever became of them, as many as may wait at once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestProposalsBy(Builder $query, ActorReference $requester): void
    {
        $query->requestedBy($requester)->newestFirst()->limit(self::PROPOSED_LIMIT);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function grantedByOwner(Builder $query, string $userId): void
    {
        $query->where('owner_user_id', $userId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function liveNow(Builder $query): void
    {
        $liveValues = array_map(fn (ShareStatus $status) => $status->value, ShareStatus::liveStates());

        $query->whereIn('status', $liveValues)->where('expires_at', '>', CarbonImmutable::now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function openedByDigest(Builder $query, string $digest): void
    {
        $query->where('token_digest', $digest);
    }

    /**
     * What a lifecycle event notifies about the share as it stands, at the moment the change was made.
     */
    private function factAt(CarbonImmutable $at): ShareFact
    {
        return new ShareFact(
            $this->id,
            $this->share_gateway_configuration_id,
            $this->status,
            $this->scope_version,
            $at,
        );
    }

    /**
     * The shares that ended before that moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedBy(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->whereNotNull('terminal_at')->where('terminal_at', '<', $cutoff);
    }

    /**
     * The shares served through a gateway configuration.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function throughGateway(Builder $query): void
    {
        $query->whereNotNull('share_gateway_configuration_id');
    }

    /**
     * One page of the shares the list filters keep, newest first, with one more than the page shows so the list knows
     * whether more follow.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listPage(Builder $query, ShareListSelection $filters): void
    {
        $query->newestFirst()->filteredBy($filters)->limit(self::LIST_PAGE_SIZE + 1);
    }

    /**
     * The shares the list filters keep: each filter that is set narrows them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function filteredBy(Builder $query, ShareListSelection $filters): void
    {
        $query->when($filters->status, fn (Builder $kept, ShareStatus $status) => $kept->inState($status))
            ->when($filters->rootType, fn (Builder $kept, string $type) => $kept->ofRootType($type))
            ->when($filters->configurationId, fn (Builder $kept, string $id) => $kept->servedBy($id))
            ->when($filters->expiresBefore, fn (Builder $kept, CarbonImmutable $cutoff) => $kept->expiringBefore($cutoff))
            ->when($filters->after, fn (Builder $kept, string $id) => $kept->olderThan($id));
    }

    /**
     * The ids of the shares that ended before the cutoff, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedBefore(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->endedBy($cutoff)->select('id');
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    /**
     * The gateway configuration that serves the share, while it is enabled.
     *
     * @return BelongsTo<ShareGatewayConfiguration, $this>
     */
    public function enabledShareGatewayConfiguration(): BelongsTo
    {
        return $this->belongsTo(ShareGatewayConfiguration::class, 'share_gateway_configuration_id')->enabled();
    }

    /**
     * The share gateway configuration the record belongs to.
     *
     * @return BelongsTo<ShareGatewayConfiguration, $this>
     */
    public function shareGatewayConfiguration(): BelongsTo
    {
        return $this->belongsTo(ShareGatewayConfiguration::class, 'share_gateway_configuration_id');
    }

    /**
     * The audits of the record.
     *
     * @return HasMany<ShareAudit, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(ShareAudit::class, 'share_id');
    }

    /**
     * The share's audit rows past their retention now, oldest first.
     *
     * @return HasMany<ShareAudit, $this>
     */
    public function auditsPastRetention(): HasMany
    {
        $now = CarbonImmutable::now();

        return $this->hasMany(ShareAudit::class, 'share_id')->pastRetentionAt($now)->oldestFirst();
    }

    /** @phpstan-assert-if-true ShareProposal $origin */
    private static function isShareProposal(
        ShareProposal|ShareGrant $origin,
    ): bool {
        return $origin instanceof ShareProposal;
    }

    /** @phpstan-assert-if-false !=null $this->token_ciphertext */
    private function hasNoReadableToken(): bool
    {
        return ! $this->isReadableNow() || $this->token_ciphertext === null;
    }
}
