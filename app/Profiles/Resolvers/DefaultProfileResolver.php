<?php

declare(strict_types=1);

namespace App\Profiles\Resolvers;

use App\Profiles\Data\ProfileBase;
use App\Resolvers\Resolver;

/**
 * The key of the profile a new agent the owner starts runs on until another is chosen: the main agent's.
 *
 * @extends Resolver<string>
 */
final class DefaultProfileResolver extends Resolver
{
    public function resolve(): string
    {
        return ProfileBase::agent()->key;
    }
}
