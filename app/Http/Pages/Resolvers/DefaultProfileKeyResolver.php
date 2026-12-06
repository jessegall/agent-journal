<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Profiles\Data\ProfileBase;
use Illuminate\Container\Attributes\Scoped;

/**
 * The key of the profile a new agent the owner starts runs on until another is chosen: the main agent's.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class DefaultProfileKeyResolver extends Resolver
{
    protected function resolveValue(): string
    {
        return ProfileBase::agent()->key;
    }
}
