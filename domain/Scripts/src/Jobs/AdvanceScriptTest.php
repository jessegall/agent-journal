<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use Domain\Scripts\Commands\AdvanceScriptTestStep\AdvanceScriptTestStepCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * @deprecated
 */
final class AdvanceScriptTest implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $runId) {}

    public function handle(JournalCommandDispatcher $journal): void
    {
        do {
            $command = new AdvanceScriptTestStepCommand($this->runId);
        } while ($journal->run('script rehearsal', $command)->get());
    }
}
