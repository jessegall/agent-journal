<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProfileResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProfileResolverScopes
{
    /**
     * Reads keys (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CURRENT_REVISIONS_OF = self::scopeCurrentRevisionsOf(...);

    /**
     * Reads key (StartProfileKey) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_KEY = self::scopeWithKey(...);

    /**
     * Reads key (StartProfileKey) and actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SCRIPTS_EDITABLE_BY = self::scopeScriptsEditableBy(...);

    /**
     * Reads keys (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_KEYS = self::scopeWithKeys(...);

    public const Closure UNRETIRED = self::scopeUnretired(...);

    public const Closure LISTED = self::scopeListed(...);

    public const Closure LIST_PAGE = self::scopeListPage(...);

    public const Closure IN_KEY_ORDER = self::scopeInKeyOrder(...);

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

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCurrentRevisionsOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->currentRevisionsOf($keys), $input->keys);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeScriptsEditableBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, ActorReference $actor) => $query->scriptsEditableBy($key, $actor), $input->key, $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithKeys(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->withKeys($keys), $input->keys);
    }

    public static function scopeUnretired(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unretired());
    }

    public static function scopeListed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->listed());
    }

    public static function scopeListPage(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->listPage());
    }

    public static function scopeInKeyOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inKeyOrder());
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

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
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
