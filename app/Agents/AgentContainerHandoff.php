<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use Closure;
use PhpOption\Option;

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
        $session = $this->takingTurnsSession($sessionId);

        if ($session->isEmpty()) {
            return false;
        }

        $takingTurns = $session->get();
        $turn = $takingTurns->turnOf($turnId);

        return $this->changeTurn($turn, $takingTurns, $change);
    }

    /** @return Option<AgentSession> */
    private function takingTurnsSession(string $sessionId): Option
    {
        $found = AgentSessionResolver::locking()->option($sessionId)->resolve();
        $session = $found->filter(static fn (AgentSession $taking) => $taking->isTakingTurns());

        return $session;
    }

    /**
     * @template TResult
     *
     * @param  Option<SessionTurn>  $turn
     * @param  Closure(SessionTurn, AgentSession): TResult  $change
     * @return TResult|false
     */
    private function changeTurn(Option $turn, AgentSession $session, Closure $change): mixed
    {
        if ($turn->isEmpty()) {
            return false;
        }

        $returningTurn = $turn->get();

        return $change($returningTurn, $session);
    }
}
