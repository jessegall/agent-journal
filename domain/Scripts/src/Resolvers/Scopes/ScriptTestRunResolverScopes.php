<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ScriptTestRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ScriptTestRunResolverScopes
{
    public const Closure OF_SOURCE = self::scopeOfSource(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfSource(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->ofSource($key), $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
