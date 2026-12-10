<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopLeftBehindDrivers;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Sessions\Commands\StopLeftBehindDrivers\StopLeftBehindDriversCommand;

/**
 * Fails the turn each left-behind driver ran and stops the driver; the driver owner then removes its container.
 *
 * @deprecated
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

        #[Many]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, FinishDriverTurnCommand|StopSessionDriverCommand, mixed, void>
     */
    public function handle(StopLeftBehindDriversCommand $command): Generator
    {
        foreach ($this->sessions->withRunningDriver()->resolve() as $session) {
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
        }
    }

    /**
     * How a turn a previous owner left running failed: its driver was lost once its prompt was accepted, its outcome
     * is unknown before.
     */
    private function lostFailureOf(AgentSession $session, string $turnId): TurnFailure
    {
        $isAccepted = $session->turnOf($turnId)->filter(static fn (SessionTurn $turn) => $turn->isRunning())->isDefined();
        $lost = TurnFailure::driverLost(self::LEFT_BEHIND_REASON);

        if ($isAccepted) {
            return $lost;
        }

        return $lost->asOutcomeUnknown();
    }
}
