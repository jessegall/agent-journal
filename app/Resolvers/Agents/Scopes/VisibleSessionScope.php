<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Agents\Models\AgentSession;
use App\Skills\Exceptions\SkillSessionHidden;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RefusingScope;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * One of the sessions the actor of this request may see; any other session, there or not, is refused alike.
 *
 * @implements RefusingScope<AgentSession>
 */
final readonly class VisibleSessionScope implements RefusingScope
{
    public function __construct(private string $sessionId, private VisibleSessionsScope $visibleSessions) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof AgentSession;
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $this->visibleSessions->apply($query);
        $query->whereKey($this->sessionId);
    }

    public function missing(): Exception
    {
        return SkillSessionHidden::create();
    }
}
