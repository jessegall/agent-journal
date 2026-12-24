<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Finishes the processes agents started whose end never reached the journal, such as while the signals were away, so none
 * counts as running for good.
 */
final readonly class UnreportedProcessFinisher
{
    /**
     * The seconds the report of an end may take before the process is looked at.
     */
    private const int REPORT_SECONDS = 30;

    /**
     * The name of its round.
     */
    private const string ROUND = 'unreported-processes';

    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private ProcessRound $round,
    ) {}

    /**
     * Finishes each process that ended, with its code and what it printed.
     */
    public function __invoke(): void
    {
        $since = now()->subSeconds(self::REPORT_SECONDS);
        $running = Process::query()->runningInBackground()->unchangedSince($since);

        foreach ($this->round->next(self::ROUND, $running) as $process) {
            $launcher = $this->drivers->processLauncherFor($process->processDriver());

            foreach ($launcher->unreportedEndOf($process->machineActorId(), $process->id) as $code) {
                $data = FinishProcessData::new($code, $launcher->outputOf($process->machineActorId(), $process->id));

                $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
            }
        }
    }
}
