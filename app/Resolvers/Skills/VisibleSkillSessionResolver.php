<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Skills\Exceptions\SkillSessionHidden;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * One session whose skills the actor of this request may see; any other session, there or not, is refused alike.
 *
 * @extends AbstractResolver<AgentSession>
 */
#[Scoped]
final class VisibleSkillSessionResolver extends AbstractResolver
{
    private function __construct(private readonly string $sessionId) {}

    public static function forSession(string $sessionId): self
    {
        return new self($sessionId);
    }

    protected function resolveValue(): AgentSession
    {
        $visible = new VisibleSkillSessionsResolver()->resolve();
        $session = $visible->firstWhere('id', $this->sessionId);

        return Option::fromValue($session)->getOrThrow(SkillSessionHidden::create());
    }
}
