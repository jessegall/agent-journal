<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Data\SkillStatus;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver as ResolverContract;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skill status of every session the actor of this request may see.
 *
 * @extends DelegatingResolver<SkillStatus>
 */
#[Scoped]
final class AuthenticatedSkillStatusResolver extends DelegatingResolver
{
    private function __construct(#[Resolver] private readonly VisibleSkillSessionsResolver $visible) {}

    protected function delegate(): ResolverContract
    {
        $sessions = $this->visible->resolve();

        return SkillStatusResolver::forSessions($sessions);
    }
}
