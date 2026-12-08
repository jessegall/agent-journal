<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SkillRefreshRequestResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SkillRefreshRequestResolverScopes
{
    public const Closure PENDING = self::scopePending(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePending(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->pending());
    }
}
