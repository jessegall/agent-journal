<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProjectResolverScopes
{
    public const Closure WITH_LINKED_FOLDER = self::scopeWithLinkedFolder(...);

    public const Closure HOLDING_LINKED_FOLDER_KEY = self::scopeHoldingLinkedFolderKey(...);

    public const Closure WITHOUT_REMOVED_FOLDER = self::scopeWithoutRemovedFolder(...);

    public const Closure IN_LABEL_ORDER = self::scopeInLabelOrder(...);

    public const Closure LISTED = self::scopeListed(...);

    public const Closure WITH_KEY = self::scopeWithKey(...);

    public const Closure WITH_FOLDER_NAME = self::scopeWithFolderName(...);

    public const Closure IN_ID_ORDER = self::scopeInIdOrder(...);

    public const Closure AFTER_ID = self::scopeAfterId(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithLinkedFolder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withLinkedFolder());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingLinkedFolderKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->holdingLinkedFolderKey($digest), $input->digest);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithoutRemovedFolder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInLabelOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inLabelOrder());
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
    public static function scopeWithKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithFolderName(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->withFolderName($folderName), $input->folderName);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInIdOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAfterId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $id) => $query->afterId($id), $input->id);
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
