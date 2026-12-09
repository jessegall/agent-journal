<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopLeftBehindDrivers;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnEnd;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Fails the turn each left-behind driver ran, stops the driver and removes its container.
 */
#[Atomic]
final readonly class StopLeftBehindDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::WITH_RUNNING_DRIVER)]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentContainerService $containers,

    ) {}

    /**
     * @return Generator<int, FinishDriverTurnCommand|StopSessionDriverCommand, mixed, void>
     */
    public function handle(StopLeftBehindDriversCommand $command): Generator
    {
        foreach ($this->sessions->resolve() as $session) {
            $driver = $session->getSessionDriver();

            if ($driver->active_turn_id !== null) {
                $end = $this->lostEndOf($session, $driver->active_turn_id);

                yield new FinishDriverTurnCommand(
                    $session->id,
                    $driver->active_turn_id,
                    $end,
                    $driver->generation,
                );
            }

            yield new StopSessionDriverCommand($session->id, $driver->generation);

            $this->containers->removeKept($session->id, $driver->generation);
        }
    }

    /**
     * How a turn a previous owner left running ended: failed once its prompt was accepted, unknown before.
     */
    private function lostEndOf(AgentSession $session, string $turnId): TurnEnd
    {
        $isAccepted = $session->turnOf($turnId)->filter(self::isRunning(...))->isDefined();

        if ($isAccepted) {
            return TurnEnd::Failed;
        }

        return TurnEnd::Unknown;
    }

    private static function isRunning(SessionTurn $turn): bool
    {
        return $turn->status === SessionTurnStatus::Running;
    }
}
