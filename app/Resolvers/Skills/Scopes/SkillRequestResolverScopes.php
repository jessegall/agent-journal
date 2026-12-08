<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SkillRequestResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SkillRequestResolverScopes
{
    public const Closure OF_REQUEST = self::scopeOfRequest(...);

    public const Closure BY_ACTOR = self::scopeByActor(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRequest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $requestId) => $query->ofRequest($requestId), $input->requestId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $input->actor);
    }
}
