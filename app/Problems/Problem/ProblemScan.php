<?php

declare(strict_types=1);

namespace App\Problems\Problem;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Data\ProblemSubject;
use App\Problems\Models\Problem;
use App\Problems\Sources\InstallationProblems;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * The scan every 15 seconds: with what it read frozen once, it reconciles each active occurrence, then each new
 * subject a source names, one command each, then claims the queued repairs; a subject that fails is reported for the
 * operator and the rest go on.
 */
final readonly class ProblemScan
{
    private const int CHUNK_LIMIT = 100;

    public function __construct(
        private InstallationProblems $installation,
        private ProblemScanContexts $contexts,
        private JournalCommands $commands,
        private ExceptionHandler $exceptions,
    ) {}

    public function scan(): void
    {
        $scan = $this->contexts->read();

        Problem::query()->active()->chunkById(self::CHUNK_LIMIT, function (Collection $problems) use ($scan): void {
            foreach ($problems as $problem) {
                $this->reconcile($problem->observation->subject, $scan);
            }
        });

        foreach ($this->installation->candidates($scan) as $subject) {
            $this->reconcile($subject, $scan);
        }

    }

    private function reconcile(ProblemSubject $subject, ProblemScanContext $scan): void
    {
        try {
            $this->commands->runAsJournal(
                CommandEntry::EngineCleanup,
                'problem scan',
                new ReconcileProblemCommand($subject, $scan),
            );
        } catch (Throwable $failure) {
            // One subject's failure keeps its recorded state; the operator reads it in the log.
            $this->exceptions->report($failure);
        }
    }
}
