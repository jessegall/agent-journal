<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Container\Attributes\Scoped;

/**
 * The key of the profile a new agent the owner starts runs on until another is chosen: the main agent's.
 *
 * @extends PageDataResolver<StartProfileKey>
 */
#[Scoped]
final class DefaultProfileKeyDataResolver extends PageDataResolver
{
    protected function resolveValue(): StartProfileKey
    {
        return ProfileBase::agent()->key;
    }
}
