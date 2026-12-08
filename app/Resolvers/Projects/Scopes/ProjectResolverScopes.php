<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProjectResolverScopes
{
    public const Closure WITH_LINKED_FOLDER = self::scopeWithLinkedFolder(...);

    /**
     * Reads digest (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_LINKED_FOLDER_KEY = self::scopeHoldingLinkedFolderKey(...);

    public const Closure WITHOUT_REMOVED_FOLDER = self::scopeWithoutRemovedFolder(...);

    public const Closure IN_LABEL_ORDER = self::scopeInLabelOrder(...);

    public const Closure LISTED = self::scopeListed(...);

    /**
     * Reads key (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_KEY = self::scopeWithKey(...);

    /**
     * Reads folderName (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_FOLDER_NAME = self::scopeWithFolderName(...);

    public const Closure IN_ID_ORDER = self::scopeInIdOrder(...);

    /**
     * Reads id (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AFTER_ID = self::scopeAfterId(...);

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

    public static function scopeWithLinkedFolder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withLinkedFolder());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingLinkedFolderKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->holdingLinkedFolderKey($digest), $input->digest);
    }

    public static function scopeWithoutRemovedFolder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder());
    }

    public static function scopeInLabelOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inLabelOrder());
    }

    public static function scopeListed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->listed());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithFolderName(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->withFolderName($folderName), $input->folderName);
    }

    public static function scopeInIdOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAfterId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $id = null) => $query->afterId($id), $input->id);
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
