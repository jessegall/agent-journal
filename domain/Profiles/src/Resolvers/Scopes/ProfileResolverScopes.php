<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProfileResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProfileResolverScopes
{
    public const Closure CURRENT_REVISIONS_OF = self::scopeCurrentRevisionsOf(...);

    public const Closure WITH_KEY = self::scopeWithKey(...);

    public const Closure SCRIPTS_EDITABLE_BY = self::scopeScriptsEditableBy(...);

    public const Closure WITH_KEYS = self::scopeWithKeys(...);

    public const Closure UNRETIRED = self::scopeUnretired(...);

    public const Closure LISTED = self::scopeListed(...);

    public const Closure IN_KEY_ORDER = self::scopeInKeyOrder(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCurrentRevisionsOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->currentRevisionsOf($keys), $input->keys);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeScriptsEditableBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, ActorReference $actor) => $query->scriptsEditableBy($key, $actor), $input->key, $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithKeys(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->withKeys($keys), $input->keys);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnretired(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unretired());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeListed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->listed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInKeyOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inKeyOrder());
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
