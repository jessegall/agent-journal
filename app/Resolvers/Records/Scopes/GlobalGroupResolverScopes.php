<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of GlobalGroupResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait GlobalGroupResolverScopes
{
    public const Closure NAMED = self::scopeNamed(...);

    public const Closure JOURNAL = self::scopeJournal(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNamed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->named($name), $input->name);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeJournal(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->journal());
    }
}
