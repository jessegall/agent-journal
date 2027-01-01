<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndQuietTerminalRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\RunSightingLog;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\StoppedAlongNoter;
use Domain\Terminals\Support\TerminalExpiryClock;
use Generator;

#[Handles(EndQuietTerminalRunCommand::class)]
final readonly class EndQuietTerminalRunHandler extends CommandHandler
{
    public function __construct(
        private TerminalExpiryClock $clock,
        private StoppedAlongNoter $stoppedAlong,
        private RunSightingLog $sightings,
    ) {}

    /**
     * Ends the chat's run when its terminal is gone for good now; one renewed or reconnected meanwhile goes on.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndDriverRunCommand, mixed, TerminalChat>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        if ($terminalChat->isSilentSinceTakenAt(now())) {
            // The listener of the ended run takes the start back.
            if ($this->sightings->seenAmong([$terminalChat->driver_run_id]) === []) {
                yield new EndDriverRunCommand($terminalChat->driver_run_id);

                return $terminalChat;
            }

            $terminalChat->keepFirstSign();
        }

        if ($this->clock->mayExpire($terminalChat->worksOnMachine()) && $terminalChat->isGoneAt(now())) {
            yield new EndDriverRunCommand($terminalChat->driver_run_id);

            $run = $terminalChat->driverRun;

            $this->stoppedAlong->noteEndedWith($terminalChat->agent_actor_id, $run->created_at);
            $this->stoppedAlong->noteCutOff($terminalChat->driver_run_id);

            if ($terminalChat->goesOnAfterCutOff()) {
                $terminalChat->reportCutOffTurn(CutOffCause::ProgramEnded);
            }
        }

        return $terminalChat;
    }
}
