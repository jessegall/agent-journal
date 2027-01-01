<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndQuietTerminalRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\RunSightingLog;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LostPrograms;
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
        private LostPrograms $lost,
    ) {}

    /**
     * Ends the chat's run when its terminal is gone for good or its program is lost now; one renewed or reconnected
     * meanwhile goes on.
     *
     * @param  EndQuietTerminalRunCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndDriverRunCommand, mixed, TerminalChat>
     */
    public function handle(EndQuietTerminalRunCommand $command, TerminalChat $terminalChat): Generator
    {
        if ($command->witnessId->isEmpty() && $command->machineStart->isEmpty() && $terminalChat->isSilentSinceTakenAt(now())) {
            // The listener of the ended run takes the start back.
            if ($this->sightings->seenAmong([$terminalChat->driver_run_id]) === []) {
                yield new EndDriverRunCommand($terminalChat->driver_run_id);

                return $terminalChat;
            }

            $terminalChat->keepFirstSign();
        }

        $isLost = $command->witnessId->map($this->lost->wasRestarted($terminalChat->id, ?))
            ->getOrCall(fn (): bool => $this->isLostWithoutWitness($command, $terminalChat));

        if ($isLost) {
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

    /**
     * Whether the chat has been quiet for so long that its terminal is gone.
     */
    private function isGone(TerminalChat $chat): bool
    {
        return $this->clock->mayExpire($chat->worksOnMachine()) && $chat->isGoneAt(now());
    }

    /**
     * Whether the program is lost without a witness run.
     */
    private function isLostWithoutWitness(EndQuietTerminalRunCommand $command, TerminalChat $chat): bool
    {
        foreach ($command->machineStart as $start) {
            foreach ($command->machineMark as $mark) {
                return $chat->is_connected
                    && $chat->machine_mark->filter(static fn (string $value): bool => $value === $mark)->isDefined()
                    && $chat->machine_start->filter(static fn (string $value): bool => $value !== $start)->isDefined();
            }

            return false;
        }

        return $this->isGone($chat) || $this->lost->isLost($chat->asResource());
    }
}
