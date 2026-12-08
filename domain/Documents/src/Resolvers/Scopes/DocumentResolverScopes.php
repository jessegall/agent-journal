<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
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

    public const Closure WITH_NUMBER = self::scopeWithNumber(...);

    public const Closure WITH_CURRENT_REVISION = self::scopeWithCurrentRevision(...);

    public const Closure WITH_DRAFT_HELD_BY = self::scopeWithDraftHeldBy(...);

    public const Closure WITH_DRAFT = self::scopeWithDraft(...);

    public const Closure WITH_CURRENT_REVISION_CARD = self::scopeWithCurrentRevisionCard(...);

    public const Closure IN_ATTENTION = self::scopeInAttention(...);

    public const Closure OWNED_BY = self::scopeOwnedBy(...);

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
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithNumber(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->withNumber($number), $input->number);
    }

    public static function scopeWithCurrentRevision(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withCurrentRevision());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithDraftHeldBy(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeInAttention(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AttentionStatus|null $status) => $query->inAttention($status), $input->status);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Actor $actor) => $query->ownedBy($actor), $input->actor);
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
