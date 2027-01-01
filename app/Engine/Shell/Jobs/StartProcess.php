<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMachineResolver;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Queue\Queue;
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
        ProcessMachineResolver $machines,
        CommandBus $commands,
        Encrypter $encrypter,
        Queue $queue,
        CommandStartCounter $starts,
    ): void {
        $reason = self::failureOf(fn (): bool => $this->start($segments, $machines, $encrypter, $starts));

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
     * Starts the reserved process, and stops it again when it was stopped while it started.
     */
    private function start(
        ShellSegmentCache $segments,
        ProcessMachineResolver $machines,
        Encrypter $encrypter,
        CommandStartCounter $starts,
    ): bool {
        $process = Process::query()->findOrFail($this->processId);

        if ($process->status->isNot(ProcessStatus::Running)) {
            return true;
        }

        if ($process->isMachineGone()) {
            return false;
        }

        $machine = $machines->at($process->location());

        // A start that failed late may have reached the machine, and the command may not run twice.
        if ($this->attempt > 1 && $machine->isHandedOver()) {
            return true;
        }

        $token = $this->tokenFor($encrypter);

        $segments->registerAgentProcess($process->actor_id, $this->processId, $process->command, $token);

        foreach ($process->commandPlace() as $place) {
            $starts->keepCommandPlace($this->processId, $place);
        }


        $segments->start($this->processId, CarbonImmutable::now()->getTimestampMs() / 1000);

        $workingFolder = $process->replaced_at->isDefined() ? $process->working_folder : new None();

        $hasStarted = $machine->start($process->command, $token, $process->is_external, $workingFolder);

        if ($process->refresh()->status->isNot(ProcessStatus::Running)) {
            $machine->stop();
        }

        return $hasStarted;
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
