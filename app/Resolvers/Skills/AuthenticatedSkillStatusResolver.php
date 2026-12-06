<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Data\SkillStatus;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skill status of every session the actor of this request may see.
 *
 * @extends DelegatingResolver<SkillStatus>
 */
#[Scoped]
final class AuthenticatedSkillStatusResolver extends DelegatingResolver
{
    protected function delegate(): Resolver
    {
        $visible = new VisibleSkillSessionsResolver()->resolve();

        return SkillStatusResolver::forSessions($visible);
    }
}
