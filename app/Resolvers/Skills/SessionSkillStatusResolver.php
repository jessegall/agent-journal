<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Data\SkillStatus;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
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
    private function __construct(private readonly string $sessionId) {}

    public static function forSession(string $sessionId): self
    {
        return new self($sessionId);
    }

    protected function delegate(): Resolver
    {
        $session = VisibleSkillSessionResolver::forSession($this->sessionId)->resolve();

        return SkillStatusResolver::forSessions(new Collection([$session]));
    }
}
