<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SharePreviewResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SharePreviewResolverScopes
{
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure STILL_OPEN = self::scopeStillOpen(...);

    public const Closure OF_ROOT = self::scopeOfRoot(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $ownerUserId) => $query->ownedBy($ownerUserId), $input->ownerUserId);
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
    public static function scopeOfRoot(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $root) => $query->ofRoot($root), $input->root);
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
}
