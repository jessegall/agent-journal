<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Support\Str;

/**
 * Starts a background process in its agent's container once it is saved, and ends it as failed when no container
 * started it.
 */
final readonly class StartProcess implements Job
{
    /**
     * The token length.
     */
    private const int TOKEN_LENGTH = 64;

    /**
     * The exit code of a command its shell could not start.
     */
    private const int NOT_STARTED = 127;

    public function __construct(public string $processId) {}

    /**
     * Starts the process, or writes that it did not start.
     */
    public function handle(ShellSegmentCache $segments, DriverRegistry $drivers, CommandBus $commands): void
    {
        $process = Process::query()->findOrFail($this->processId);
        $token = Str::random(self::TOKEN_LENGTH);
        $start = new ProcessStartOptions($this->processId, $process->actor_id, $process->command, $token);

        $segments->registerProcess($process->actor_id, $this->processId, $process->command, $token);

        if ($drivers->processLauncherFor($process->driver)->start($start)) {
            return;
        }

        $data = FinishProcessData::from([
            'output' => __('core.engine.shell.jobs.start_process.not_started'),
            'exitCode' => self::NOT_STARTED,
        ]);

        $commands->dispatch(new FinishProcessCommand($this->processId, $data));
    }
}
