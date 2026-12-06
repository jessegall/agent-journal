<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Data\SkillStatus;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver as ResolverContract;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The skill status of one session the actor of this request may see; another session is refused.
 *
 * @extends DelegatingResolver<SkillStatus>
 */
#[Scoped]
final class SessionSkillStatusResolver extends DelegatingResolver
{
    private function __construct(
        #[Resolver(initializer: self::sessionOf(...))]
        private readonly VisibleSkillSessionResolver $session,
    ) {}

    public static function forSession(string $sessionId): self
    {
        return self::construct(sessionId: $sessionId);
    }

    protected function delegate(): ResolverContract
    {
        $sessions = new Collection([$this->session->resolve()]);

        return SkillStatusResolver::forSessions($sessions);
    }

    // @phpstan-ignore method.unused (the #[Resolver] initializer of the constructor calls it)
    private static function sessionOf(string $sessionId): VisibleSkillSessionResolver
    {
        return VisibleSkillSessionResolver::forSession($sessionId);
    }
}
