<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RetainedDraftResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RetainedDraftResolverScopes
{
    public const Closure FOR_RECOVERY = self::scopeForRecovery(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForRecovery(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forRecovery());
    }
}
