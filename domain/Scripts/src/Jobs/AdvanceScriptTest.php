<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Scripts\Commands\AdvanceScriptTestStep\AdvanceScriptTestStepCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class AdvanceScriptTest implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $runId) {}

    public function handle(JournalCommandDispatcher $journal): void
    {
        do {
            $command = new AdvanceScriptTestStepCommand($this->runId);
        } while ($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $command)->get());
    }
}
