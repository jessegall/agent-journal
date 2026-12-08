<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of StackMeasurementLogResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait StackMeasurementLogResolverScopes
{
    public const Closure OF_STACKS = self::scopeOfStacks(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfStacks(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofStacks($ids), $input->ids);
    }
}
