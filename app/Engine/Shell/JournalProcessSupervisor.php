<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads and changes the processes that do work of the journal itself.
 */
#[Scoped]
final readonly class JournalProcessSupervisor implements Contracts\JournalProcessSupervisor
{
    public function __construct(
        private Contracts\ProcessReader $processes,
        private JournalProcessLauncher $launcher,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function observationOf(RecordReference $work): Option
    {
        return Process::query()->withOutputEnd()->forWork($work)->option()
            ->map(fn (Process $process): ProcessObservation => $this->processes->progressOf($process->asResource()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isStartLost(RecordReference $work): bool
    {
        return Process::query()->withoutOutput()->forWork($work)->runningInBackground()->option()
            ->filter(static fn (Process $process): bool => $process->isStartOverdue())
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordStart(RecordReference $work): void
    {
        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, microtime(true));

        foreach (Process::query()->forWork($work)->runningInBackground()->pluck('id') as $processId) {
            $this->commands->dispatch(new RecordShellSegmentSignalCommand((string) $processId, $data));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function end(RecordReference $work): void
    {
        foreach (Process::query()->forWork($work)->pendingInBackground()->get() as $process) {
            $this->dispatchUnlessEnded($this->endingOf($process));
        }
    }

    /**
     * The command that ends the process as its work did: a stop for one that still waits in the line or whose work was
     * cancelled.
     *
     * @param  Process  $process
     * @return Command<mixed>
     */
    private function endingOf(Process $process): Command
    {
        $code = $this->launcher->unreportedEndOf($process->machineActorId(), $process->id)
            ->getOrElse(ExitCodeReader::STOPPED);

        if ($code === ExitCodeReader::STOPPED || $process->status->is(ProcessStatus::Queued)) {
            return new StopProcessCommand($process->id);
        }

        $output = $this->launcher->outputOf($process->machineActorId(), $process->id);

        return new FinishProcessCommand($process->id, FinishProcessData::new($code, $output));
    }

    /**
     * Changes the process, unless it ended in the meantime.
     *
     * @param  Command<mixed>  $command
     */
    private function dispatchUnlessEnded(Command $command): void
    {
        try {
            $this->commands->dispatch($command);
        } catch (ProcessRefused) {
            return;
        }
    }
}
