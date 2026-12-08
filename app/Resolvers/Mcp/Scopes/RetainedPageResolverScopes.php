<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of RetainedPageResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RetainedPageResolverScopes
{
    public const Closure EXPIRED = self::scopeExpired(...);

    public const Closure UNEXPIRED_AT = self::scopeUnexpiredAt(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpired(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->expired());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnexpiredAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->unexpiredAt($moment), $input->moment);
    }
}
