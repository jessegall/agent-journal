<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Enums\AttentionStatus;

/**
 * The scopes of DocumentResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait DocumentResolverScopes
{
    public const Closure LIBRARY_ENTRIES = self::scopeLibraryEntries(...);

    public const Closure AS_LIBRARY_ENTRIES = self::scopeAsLibraryEntries(...);

    public const Closure SHARED_PUBLISHED = self::scopeSharedPublished(...);

    public const Closure WITH_PUBLISHED_REVISION = self::scopeWithPublishedRevision(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_NUMBER = self::scopeWithNumber(...);

    public const Closure WITH_CURRENT_REVISION = self::scopeWithCurrentRevision(...);

    /**
     * Reads author (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_DRAFT_HELD_BY = self::scopeWithDraftHeldBy(...);

    public const Closure WITH_DRAFT = self::scopeWithDraft(...);

    public const Closure WITH_CURRENT_REVISION_CARD = self::scopeWithCurrentRevisionCard(...);

    /**
     * Reads status (AttentionStatus|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_ATTENTION = self::scopeInAttention(...);

    /**
     * Reads actor (Actor) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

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
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    public static function scopeLibraryEntries(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->libraryEntries());
    }

    public static function scopeAsLibraryEntries(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries());
    }

    public static function scopeSharedPublished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sharedPublished());
    }

    public static function scopeWithPublishedRevision(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withPublishedRevision());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithNumber(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->withNumber($number), $input->number);
    }

    public static function scopeWithCurrentRevision(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withCurrentRevision());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithDraftHeldBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author) => $query->withDraftHeldBy($author), $input->author);
    }

    public static function scopeWithDraft(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withDraft());
    }

    public static function scopeWithCurrentRevisionCard(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withCurrentRevisionCard());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInAttention(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AttentionStatus|null $status = null) => $query->inAttention($status), $input->status);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOwnedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Actor $actor) => $query->ownedBy($actor), $input->actor);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
