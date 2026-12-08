<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Models\Support\JournalBuilder;
use App\Skills\Enums\GenerationStatus;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SkillGenerationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SkillGenerationResolverScopes
{
    public const Closure IN_STATE = self::scopeInState(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInState(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, GenerationStatus $status) => $query->inState($status), $input->status);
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
