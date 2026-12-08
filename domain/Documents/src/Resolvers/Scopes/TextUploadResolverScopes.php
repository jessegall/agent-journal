<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of TextUploadResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TextUploadResolverScopes
{
    public const Closure UNEXPIRED = self::scopeUnexpired(...);

    public const Closure ALREADY_SEALED = self::scopeAlreadySealed(...);

    public const Closure UNCONSUMED = self::scopeUnconsumed(...);

    public const Closure ACROSS_SESSIONS = self::scopeAcrossSessions(...);

    public const Closure EXPIRED_AT = self::scopeExpiredAt(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnexpired(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unexpired());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAlreadySealed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->alreadySealed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnconsumed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unconsumed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossSessions(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSessions());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpiredAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->expiredAt($moment), $input->moment);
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
