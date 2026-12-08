<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ProfileDraftResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProfileDraftResolverScopes
{
    public const Closure OF_PROFILE = self::scopeOfProfile(...);

    public const Closure OF_PROFILES = self::scopeOfProfiles(...);

    public const Closure IN_PROFILE_ORDER = self::scopeInProfileOrder(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfProfile(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $profile) => $query->ofProfile($profile), $input->profile);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfProfiles(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $profiles) => $query->ofProfiles($profiles), $input->profiles);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProfileOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inProfileOrder());
    }
}
