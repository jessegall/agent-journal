<?php

declare(strict_types=1);

namespace App\Problems;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\JournalCommands;
use App\Models\Problems\Problem;
use App\Problems\Commands\FixProblem\FixProblemCommand;
use App\Problems\Commands\ReleaseProblemRepair\ReleaseProblemRepairCommand;
use Illuminate\Database\Eloquent\Collection;

/**
 * Claims the queued repairs, one command each in its own transaction: a claim the domain refuses rolls back and is
 * released with its safe reason, and the claims after it go on.
 */
final readonly class ProblemRepairQueue
{
    private const int CHUNK_LIMIT = 100;

    private const string TRUSTED_ENTRY = 'problem repair';

    public function __construct(private JournalCommands $commands) {}

    public function claimQueued(): void
    {
        Problem::query()->awaitingRepair()->chunkById(self::CHUNK_LIMIT, function (Collection $problems): void {
            foreach ($problems as $problem) {
                $intent = $problem->queuedIntent();

                if ($intent !== null) {
                    $this->claim($problem->id, $intent->key);
                }
            }
        });
    }

    private function claim(string $problemId, string $intentKey): void
    {
        try {
            $this->commands->runAsJournal(
                CommandEntry::EngineMaintenance,
                self::TRUSTED_ENTRY,
                new FixProblemCommand($problemId, $intentKey),
            );
        } catch (CommandRefusal $refusal) {
            $this->commands->runAsJournal(
                CommandEntry::EngineMaintenance,
                self::TRUSTED_ENTRY,
                new ReleaseProblemRepairCommand($problemId, $intentKey, $refusal->getMessage()),
            );
        }
    }
}
