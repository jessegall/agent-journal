<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareListSelection;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareResolverScopes
{
    public const Closure HOLDING_AUDITS_PAST_RETENTION = self::scopeHoldingAuditsPastRetention(...);

    /**
     * Reads linkId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_MEMBER_ON_LINK = self::scopeWithMemberOnLink(...);

    /**
     * Reads record (RecordIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure APPROVING_MEMBER = self::scopeApprovingMember(...);

    public const Closure STILL_OPEN = self::scopeStillOpen(...);

    public const Closure AWAITING_GATEWAY = self::scopeAwaitingGateway(...);

    /**
     * Reads status (ShareStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATE = self::scopeInState(...);

    /**
     * Reads type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ROOT_TYPE = self::scopeOfRootType(...);

    /**
     * Reads deadline (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure EXPIRING_BEFORE = self::scopeExpiringBefore(...);

    /**
     * Reads id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    public const Closure EXPIRY_BATCH = self::scopeExpiryBatch(...);

    public const Closure PAST_DEADLINE = self::scopePastDeadline(...);

    /**
     * Reads configurationId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SERVED_BY = self::scopeServedBy(...);

    /**
     * Reads configurationId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DEPENDING_ON = self::scopeDependingOn(...);

    public const Closure PROPOSED_NOW = self::scopeProposedNow(...);

    /**
     * Reads requester (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure REQUESTED_BY = self::scopeRequestedBy(...);

    /**
     * Reads requester (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NEWEST_PROPOSALS_BY = self::scopeNewestProposalsBy(...);

    /**
     * Reads userId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure GRANTED_BY_OWNER = self::scopeGrantedByOwner(...);

    public const Closure LIVE_NOW = self::scopeLiveNow(...);

    /**
     * Reads digest (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OPENED_BY_DIGEST = self::scopeOpenedByDigest(...);

    /**
     * Reads cutoff (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ENDED_BY = self::scopeEndedBy(...);

    public const Closure THROUGH_GATEWAY = self::scopeThroughGateway(...);

    /**
     * Reads filters (ShareListSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LIST_PAGE = self::scopeListPage(...);

    /**
     * Reads filters (ShareListSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FILTERED_BY = self::scopeFilteredBy(...);

    /**
     * Reads cutoff (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ENDED_BEFORE = self::scopeEndedBefore(...);

    /**
     * Reads root (RecordIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ROOT = self::scopeOfRoot(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    /**
     * Reads reference (int|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    public static function scopeHoldingAuditsPastRetention(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->holdingAuditsPastRetention());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithMemberOnLink(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->withMemberOnLink($linkId), $input->linkId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeApprovingMember(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->approvingMember($record), $input->record);
    }

    public static function scopeStillOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->stillOpen());
    }

    public static function scopeAwaitingGateway(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->awaitingGateway());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInState(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ShareStatus $status) => $query->inState($status), $input->status);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRootType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->ofRootType($type), $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeExpiringBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $deadline) => $query->expiringBefore($deadline), $input->deadline);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOlderThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->olderThan($id), $input->id);
    }

    public static function scopeExpiryBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->expiryBatch());
    }

    public static function scopePastDeadline(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pastDeadline());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeServedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->servedBy($configurationId), $input->configurationId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDependingOn(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->dependingOn($configurationId), $input->configurationId);
    }

    public static function scopeProposedNow(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->proposedNow());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRequestedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->requestedBy($requester), $input->requester);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNewestProposalsBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->newestProposalsBy($requester), $input->requester);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeGrantedByOwner(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->grantedByOwner($userId), $input->userId);
    }

    public static function scopeLiveNow(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->liveNow());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOpenedByDigest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->openedByDigest($digest), $input->digest);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeEndedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBy($cutoff), $input->cutoff);
    }

    public static function scopeThroughGateway(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->throughGateway());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->listPage($filters), $input->filters);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFilteredBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->filteredBy($filters), $input->filters);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeEndedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBefore($cutoff), $input->cutoff);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRoot(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $root) => $query->ofRoot($root), $input->root);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNumberedInJournal(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithReference(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function holdingAuditsPastRetention(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingAuditsPastRetention()));
    }

    public function withMemberOnLink(string $linkId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->withMemberOnLink($linkId), $linkId));
    }

    public function approvingMember(RecordIdentity $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->approvingMember($record), $record));
    }

    public function stillOpen(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->stillOpen()));
    }

    public function awaitingGateway(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->awaitingGateway()));
    }

    public function inState(ShareStatus $status): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ShareStatus $status) => $query->inState($status), $status));
    }

    public function ofRootType(string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->ofRootType($type), $type));
    }

    public function expiringBefore(CarbonImmutable $deadline): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $deadline) => $query->expiringBefore($deadline), $deadline));
    }

    public function olderThan(string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->olderThan($id), $id));
    }

    public function expiryBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->expiryBatch()));
    }

    public function pastDeadline(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->pastDeadline()));
    }

    public function servedBy(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->servedBy($configurationId), $configurationId));
    }

    public function dependingOn(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->dependingOn($configurationId), $configurationId));
    }

    public function proposedNow(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->proposedNow()));
    }

    public function requestedBy(ActorReference $requester): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->requestedBy($requester), $requester));
    }

    public function newestProposalsBy(ActorReference $requester): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->newestProposalsBy($requester), $requester));
    }

    public function grantedByOwner(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->grantedByOwner($userId), $userId));
    }

    public function liveNow(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->liveNow()));
    }

    public function openedByDigest(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->openedByDigest($digest), $digest));
    }

    public function endedBy(CarbonImmutable $cutoff): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBy($cutoff), $cutoff));
    }

    public function throughGateway(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->throughGateway()));
    }

    public function listPage(ShareListSelection $filters): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->listPage($filters), $filters));
    }

    public function filteredBy(ShareListSelection $filters): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->filteredBy($filters), $filters));
    }

    public function endedBefore(CarbonImmutable $cutoff): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBefore($cutoff), $cutoff));
    }

    public function ofRoot(RecordIdentity $root): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $root) => $query->ofRoot($root), $root));
    }

    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $number));
    }

    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $reference));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function inProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $projectId));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }

    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }

    public function ofShareGatewayConfiguration(string $shareGatewayConfigurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayConfigurationId) => $query->whereRelatedKey('shareGatewayConfiguration', $shareGatewayConfigurationId), $shareGatewayConfigurationId));
    }
}
