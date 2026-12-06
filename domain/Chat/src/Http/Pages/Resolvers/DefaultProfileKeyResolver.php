<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Profiles\Data\ProfileBase;
use App\Profiles\ProfileKey;
use Illuminate\Container\Attributes\Scoped;

/**
 * The key of the profile a new agent the owner starts runs on until another is chosen: the main agent's.
 *
 * @extends PageDataResolver<ProfileKey>
 */
#[Scoped]
final class DefaultProfileKeyResolver extends PageDataResolver
{
    protected function resolveValue(): ProfileKey
    {
        return ProfileBase::agent()->key;
    }
}
