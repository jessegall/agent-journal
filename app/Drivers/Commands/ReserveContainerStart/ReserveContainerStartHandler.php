<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\AgentContainerHandoff;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\RoutineCommandScope;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use Generator;

/**
 * Reserves the turn's container start once and makes the turn's token the session's credential before Docker starts it.
 */
#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'container start reservation')]
final readonly class ReserveContainerStartHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerHandoff $handoff,
        private TurnTokenFactory $tokens,
        private RoutineCommandScope $routine,
    ) {}

    /**
     * @return Generator<int, ReplaceSessionTokenCommand, mixed, bool>
     */
    public function handle(ReserveContainerStartCommand $command): Generator
    {
        $isReserved = $this->handoff->run($command->sessionId, $command->turnId, fn (SessionTurn $turn) => $this->reserve($turn, $command->digest));

        if (! $isReserved) {
            $this->routine->recordDecision($command, false);

            return false;
        }

        $turn = $this->reservedTurn($command);
        $digest = $this->tokenDigestOf($turn);

        yield new ReplaceSessionTokenCommand($turn->session_id, $digest);

        $this->routine->recordDecision($command, true);

        return true;
    }

    private function reservedTurn(ReserveContainerStartCommand $command): SessionTurn
    {
        $session = AgentSessionResolver::one($command->sessionId)->resolve();

        return $session->turnOf($command->turnId)->get();
    }

    /**
     * The digest of a new session token made for the turn's container.
     */
    private function tokenDigestOf(SessionTurn $turn): string
    {
        $token = $this->tokens->make($turn);

        return SessionToken::digestOf($token);
    }

    private function reserve(SessionTurn $turn, string $digest): bool
    {
        if ($this->hasNoReservableStart($turn)) {
            return false;
        }

        $turn->reserveContainerStart($digest);

        return true;
    }

    private function hasNoReservableStart(SessionTurn $turn): bool
    {
        return $turn->status !== SessionTurnStatus::Reserved || $turn->container_start_digest !== null;
    }
}
