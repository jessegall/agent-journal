<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use Generator;

#[Handles(StopProcessCommand::class)]
final readonly class StopProcessHandler extends CommandHandler
{
    /**
     * The exit code of a program that was stopped.
     */
    private const int STOPPED_EXIT_CODE = 143;

    public function __construct(private DriverRegistry $drivers) {}

    /**
     * Stops the process, keeps what it printed, and reports its end, as a stopped program reports none itself.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, RecordShellSegmentSignalCommand, mixed, Process>
     */
    public function handle(StopProcessCommand $command, Process $process): Generator
    {
        $launcher = $this->drivers->processLauncherFor($process->driver);
        $output = $launcher->outputOf($process->actor_id, $command->processId);

        $process->stop(StopProcessData::from(['output' => $output]));
        $launcher->stop($process->actor_id, $command->processId);

        yield new RecordShellSegmentSignalCommand($command->processId, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => microtime(true),
            'exitCode' => self::STOPPED_EXIT_CODE,
        ]));

        return $process;
    }
}
