<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SettingsRecordResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SettingsRecordResolverScopes
{
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure OF_OWNERS = self::scopeOfOwners(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $owner) => $query->ownedBy($owner), $input->owner);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfOwners(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $owners) => $query->ofOwners($owners), $input->owners);
    }
}
