<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Gives a reserved background process to its driver. A start that fails is tried again on the queue, and the last one
 * ends the process with the reason.
 */
final readonly class StartProcess implements Job
{
    /**
     * The exit code of a command its shell could not start.
     */
    public const int NOT_STARTED = 127;

    /**
     * How often a start is tried.
     */
    private const int TRIES_LIMIT = 3;

    /**
     * The seconds between two tries, in which a container that is being replaced comes back.
     */
    private const int RETRY_SECONDS = 5;

    public function __construct(public string $processId, public int $attempt = 1) {}

    /**
     * Starts the process, tries it again later, or writes that it did not start.
     */
    public function handle(
        ShellSegmentCache $segments,
        DriverRegistry $drivers,
        CommandBus $commands,
        ConnectionInterface $database,
        Encrypter $encrypter,
        Queue $queue,
    ): void {
        $start = fn (): bool => $this->start($segments, $drivers, $encrypter);
        $reason = self::failureOf(static fn (): bool => $database->transaction($start));

        if ($reason->isEmpty()) {
            return;
        }

        if ($this->attempt < self::TRIES_LIMIT) {
            $queue->later(self::RETRY_SECONDS, new self($this->processId, $this->attempt + 1));

            return;
        }

        $data = FinishProcessData::new(self::NOT_STARTED, $reason);

        $commands->dispatch(new FinishProcessCommand($this->processId, $data));
    }

    /**
     * Why the start failed; none when the machine of the process took it.
     *
     * @param  Closure(): bool  $start
     * @return Option<string>
     */
    private static function failureOf(Closure $start): Option
    {
        try {
            if ($start()) {
                return new None();
            }

            return new Some(__('core.engine.shell.jobs.start_process.not_started'));
        } catch (Throwable $failure) {
            report($failure);

            return new Some(__('core.engine.shell.start_lost'));
        }
    }

    /**
     * Starts the reserved process while a stop cannot take its row.
     */
    private function start(ShellSegmentCache $segments, DriverRegistry $drivers, Encrypter $encrypter): bool
    {
        $process = Process::query()->lockForUpdate()->findOrFail($this->processId);

        if ($process->status->isNot(ProcessStatus::Running)) {
            return true;
        }

        if (! $process->worksInAgentContainer() && $process->getRun()->machineRun()->is_ended) {
            return false;
        }

        $launcher = $drivers->processLauncherFor($process->processDriver());

        // A start that failed late may have reached the machine, and the command may not run twice.
        if ($this->attempt > 1 && $launcher->isHandedOver($process->machineActorId(), $this->processId)) {
            return true;
        }

        $token = $this->tokenFor($encrypter);

        $start = new ProcessStartOptions(
            $this->processId,
            $process->machineActorId(),
            $process->getRun()->machineRun()->id,
            $process->command,
            $token,
        );

        $segments->registerProcess($process->actor_id, $this->processId, $process->command, $token);

        $segments->start($this->processId, CarbonImmutable::now()->getTimestampMs() / 1000);

        return $launcher->start($start);
    }

    /**
     * The token the process reports with: the same each time its start is tried again, so a start that was already on
     * its way still reports.
     */
    private function tokenFor(Encrypter $encrypter): string
    {
        return hash_hmac('sha256', "process:{$this->processId}", $encrypter->getKey());
    }
}
