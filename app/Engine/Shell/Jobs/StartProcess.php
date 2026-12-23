<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Gives a reserved background process to its driver and records a start that failed.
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
    public function handle(
        ShellSegmentCache $segments,
        DriverRegistry $drivers,
        CommandBus $commands,
        ConnectionInterface $database,
    ): void {
        if ($database->transaction(fn (): bool => $this->start($segments, $drivers))) {
            return;
        }

        $data = FinishProcessData::new(self::NOT_STARTED, __('core.engine.shell.jobs.start_process.not_started'));

        $commands->dispatch(new FinishProcessCommand($this->processId, $data));
    }

    /**
     * Starts the reserved process while a stop cannot take its row.
     */
    private function start(ShellSegmentCache $segments, DriverRegistry $drivers): bool
    {
        $process = Process::query()->lockForUpdate()->findOrFail($this->processId);

        if ($process->status->isNot(ProcessStatus::Running)) {
            return true;
        }

        if (! $process->worksInAgentContainer() && $process->getRun()->is_ended) {
            return false;
        }

        $token = Str::random(self::TOKEN_LENGTH);
        $start = new ProcessStartOptions(
            $this->processId,
            $process->actor_id,
            $process->run_id,
            $process->command,
            $token,
        );

        $segments->registerProcess($process->actor_id, $this->processId, $process->command, $token);

        $segments->start($this->processId, CarbonImmutable::now()->getTimestampMs() / 1000);

        return $drivers->processLauncherFor($process->processDriver())->start($start);
    }
}
