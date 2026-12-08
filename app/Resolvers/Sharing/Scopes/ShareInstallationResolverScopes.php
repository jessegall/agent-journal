<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ShareInstallationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareInstallationResolverScopes
{
    public const Closure NAMED = self::scopeNamed(...);

    public const Closure LEASED_NOW = self::scopeLeasedNow(...);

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
    public static function scopeLeasedNow(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->leasedNow());
    }
}
