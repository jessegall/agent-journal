<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use Closure;

final readonly class AgentContainerHandoff
{
    public function __construct(private SessionDriverLock $locks) {}

    /**
     * @template TResult
     *
     * @param  Closure(SessionTurn, AgentSession): TResult  $change
     * @return TResult|false
     */
    public function run(string $sessionId, string $turnId, Closure $change): mixed
    {
        $this->locks->assertHeld($sessionId);
        $found = AgentSessionResolver::locking()->option($sessionId)->resolve();
        $session = $found->filter(static fn (AgentSession $taking) => $taking->isTakingTurns());

        if ($session->isEmpty()) {
            return false;
        }

        $turn = $session->get()->turnOf($turnId);

        if ($turn->isEmpty()) {
            return false;
        }

        return $change($turn->get(), $session->get());
    }
}
