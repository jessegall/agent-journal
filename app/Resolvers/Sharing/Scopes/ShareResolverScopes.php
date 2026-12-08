<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareListSelection;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareResolverScopes
{
    public const Closure WITH_MEMBER_ON_LINK = self::scopeWithMemberOnLink(...);

    public const Closure APPROVING_MEMBER = self::scopeApprovingMember(...);

    public const Closure STILL_OPEN = self::scopeStillOpen(...);

    public const Closure AWAITING_GATEWAY = self::scopeAwaitingGateway(...);

    public const Closure IN_STATE = self::scopeInState(...);

    public const Closure OF_ROOT_TYPE = self::scopeOfRootType(...);

    public const Closure EXPIRING_BEFORE = self::scopeExpiringBefore(...);

    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    public const Closure EXPIRY_BATCH = self::scopeExpiryBatch(...);

    public const Closure PAST_DEADLINE = self::scopePastDeadline(...);

    public const Closure SERVED_BY = self::scopeServedBy(...);

    public const Closure PROPOSED_NOW = self::scopeProposedNow(...);

    public const Closure REQUESTED_BY = self::scopeRequestedBy(...);

    public const Closure GRANTED_BY_OWNER = self::scopeGrantedByOwner(...);

    public const Closure LIVE_NOW = self::scopeLiveNow(...);

    public const Closure OPENED_BY_DIGEST = self::scopeOpenedByDigest(...);

    public const Closure ENDED_BY = self::scopeEndedBy(...);

    public const Closure THROUGH_GATEWAY = self::scopeThroughGateway(...);

    public const Closure FILTERED_BY = self::scopeFilteredBy(...);

    public const Closure ENDED_BEFORE = self::scopeEndedBefore(...);

    public const Closure OF_ROOT = self::scopeOfRoot(...);

    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithMemberOnLink(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->withMemberOnLink($linkId), $input->linkId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeApprovingMember(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->approvingMember($record), $input->record);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeStillOpen(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->stillOpen());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAwaitingGateway(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->awaitingGateway());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInState(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ShareStatus $status) => $query->inState($status), $input->status);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRootType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->ofRootType($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpiringBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $deadline) => $query->expiringBefore($deadline), $input->deadline);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOlderThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->olderThan($id), $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpiryBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->expiryBatch());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePastDeadline(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pastDeadline());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeServedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->servedBy($configurationId), $input->configurationId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeProposedNow(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->proposedNow());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRequestedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->requestedBy($requester), $input->requester);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeGrantedByOwner(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->grantedByOwner($userId), $input->userId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLiveNow(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->liveNow());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOpenedByDigest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->openedByDigest($digest), $input->digest);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeEndedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBy($cutoff), $input->cutoff);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeThroughGateway(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->throughGateway());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFilteredBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->filteredBy($filters), $input->filters);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeEndedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->endedBefore($cutoff), $input->cutoff);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRoot(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $root) => $query->ofRoot($root), $input->root);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNumberedInJournal(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithReference(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
