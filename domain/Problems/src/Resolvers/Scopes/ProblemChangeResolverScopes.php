<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProblemChangeResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProblemChangeResolverScopes
{
    public const Closure AFTER_SEQUENCE = self::scopeAfterSequence(...);

    public const Closure MADE_BEFORE = self::scopeMadeBefore(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAfterSequence(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $sequence) => $query->afterSequence($sequence), $input->sequence);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMadeBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $time) => $query->madeBefore($time), $input->time);
    }
}
