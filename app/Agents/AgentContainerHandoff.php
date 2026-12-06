<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use Closure;

final readonly class AgentContainerHandoff
{
    public function __construct(private SessionDriverLock $locks) {}

    /** @param Closure(SessionTurn, AgentSession): bool $change */
    public function run(string $turnId, Closure $change): bool
    {
        $found = SessionTurnResolver::optionalById($turnId)->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $sessionId = $found->get()->session_id;
        $this->locks->assertHeld($sessionId);
        $session = AgentSessionResolver::ofId($sessionId)->locked()->optional()->resolve();
        $turn = SessionTurnResolver::withIdInSession($turnId, $sessionId)->locked()->optional()->resolve();

        if ($session->isEmpty() || $turn->isEmpty() || ! $session->get()->isTakingTurns()) {
            return false;
        }

        return $change($turn->get(), $session->get());
    }
}
