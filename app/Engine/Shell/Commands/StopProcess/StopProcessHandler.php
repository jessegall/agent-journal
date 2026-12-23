<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(StopProcessCommand::class)]
final readonly class StopProcessHandler extends CommandHandler
{
    /**
     * The exit code of a program that was stopped.
     */
    private const int STOPPED_EXIT_CODE = 143;

    public function __construct(private DriverRegistry $drivers, private ProcessQueue $queue) {}

    /**
     * Stops the process, keeps what it printed, and reports its end, as a stopped program reports none itself.
     *
     * @param  StopProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, RecordShellSegmentSignalCommand|StartProcess, mixed, Process>
     */
    public function handle(StopProcessCommand $command, Process $process): Generator
    {
        if ($process->status->is(ProcessStatus::Queued)) {
            $process->stop(StopProcessData::from(['output' => new None()]));

            return $process;
        }

        $launcher = $this->drivers->processLauncherFor($process->processDriver());
        $output = $launcher->outputOf($process->actor_id, $command->processId);

        $process->stop(StopProcessData::from(['output' => $output]));
        $launcher->stop($process->actor_id, $command->processId);

        yield new RecordShellSegmentSignalCommand(
            $command->processId,
            RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), self::STOPPED_EXIT_CODE),
        );

        yield from $this->queue->fill();

        return $process;
    }
}
