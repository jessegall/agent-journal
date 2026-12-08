<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers\Scopes;

use App\Models\Support\JournalBuilder;
use App\States\Data\StackTarget;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of HookCallResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait HookCallResolverScopes
{
    public const Closure FOR_HOOK_ID = self::scopeForHookId(...);

    public const Closure ACROSS_EVERY_AGENT = self::scopeAcrossEveryAgent(...);

    public const Closure FOR_SESSION = self::scopeForSession(...);

    public const Closure PRUNABLE_BEFORE = self::scopePrunableBefore(...);

    public const Closure AUTHORIZED_FOR = self::scopeAuthorizedFor(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForHookId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $hookId) => $query->forHookId($hookId), $input->hookId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossEveryAgent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossEveryAgent());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForSession(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $sessionId) => $query->forSession($sessionId), $input->sessionId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePrunableBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $cutoff) => $query->prunableBefore($cutoff), $input->cutoff);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAuthorizedFor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StackTarget $target) => $query->authorizedFor($target), $input->target);
    }
}
