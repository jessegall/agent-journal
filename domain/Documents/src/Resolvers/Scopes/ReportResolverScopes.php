<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\Contracts\Actor;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Enums\AttentionStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of ReportResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ReportResolverScopes
{
    public const Closure AS_LIBRARY_ENTRIES = self::scopeAsLibraryEntries(...);

    public const Closure IDS_MATCHING = self::scopeIdsMatching(...);

    public const Closure SHARED_PUBLISHED = self::scopeSharedPublished(...);

    public const Closure WITH_ANY_NUMBER = self::scopeWithAnyNumber(...);

    public const Closure IN_ATTENTION = self::scopeInAttention(...);

    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure WITH_BODY_BYTES = self::scopeWithBodyBytes(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure MATCHING_TEXT = self::scopeMatchingText(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAsLibraryEntries(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->asLibraryEntries());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeIdsMatching(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->idsMatching($words), $input->words);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSharedPublished(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sharedPublished());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAnyNumber(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $numbers) => $query->withAnyNumber($numbers), $input->numbers);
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithBodyBytes(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withBodyBytes());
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
    public static function scopeMatchingText(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->matchingText($words), $input->words);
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
