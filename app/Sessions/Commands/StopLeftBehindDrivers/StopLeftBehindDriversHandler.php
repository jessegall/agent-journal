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
use App\Sessions\Data\TurnFailure;
use App\Sessions\Enums\SessionTurnStatus;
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
    private const string LEFT_BEHIND_REASON = 'The driver owner that ran the turn stopped before the turn ended.';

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
                $failure = $this->lostFailureOf($session, $driver->active_turn_id);

                yield new FinishDriverTurnCommand(
                    $session->id,
                    $driver->active_turn_id,
                    $driver->generation,
                    $failure,
                );
            }

            yield new StopSessionDriverCommand($session->id, $driver->generation);

            $this->containers->removeKept($session->id, $driver->generation);
        }
    }

    /**
     * How a turn a previous owner left running failed: its driver was lost once its prompt was accepted, its outcome
     * is unknown before.
     */
    private function lostFailureOf(AgentSession $session, string $turnId): TurnFailure
    {
        $isAccepted = $session->turnOf($turnId)->filter(self::isRunning(...))->isDefined();
        $lost = TurnFailure::driverLost(self::LEFT_BEHIND_REASON);

        if ($isAccepted) {
            return $lost;
        }

        return $lost->asOutcomeUnknown();
    }

    private static function isRunning(SessionTurn $turn): bool
    {
        return $turn->status === SessionTurnStatus::Running;
    }
}
