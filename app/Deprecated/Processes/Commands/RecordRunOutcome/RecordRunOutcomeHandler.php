<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordRunOutcome;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\RunOutcome;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;

/**
 * Records the result under the attempt's own lock: the first authoritative result wins over loss evidence that arrives
 * with it or after it; a signed result corrects a provisional Unknown in place; and a second authoritative result that
 * disagrees is refused and kept as a conflict.
 *
 * @deprecated
 */
final readonly class RecordRunOutcomeHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordRunOutcomeCommand $command): void
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        $kept = $run->outcome;

        if ($kept->isEmpty()) {
            $run->createRunOutcome($command->result, $command->source);

            return;
        }

        $this->settle($run, $kept->get(), $command->result, $command->source);
    }

    private function settle(ProcessRun $run, RunOutcome $kept, RunLogicalResult $result, RunResultSource $source): void
    {
        if ($this->keepsOutcome($source, $kept, $result)) {
            return;
        }

        if ($kept->isProvisional()) {
            $kept->correct($result, $source);

            return;
        }

        $run->createRunResultConflict($kept, $result);
    }

    private function keepsOutcome(
        RunResultSource $source,
        RunOutcome $kept,
        RunLogicalResult $result,
    ): bool {
        return ! $source->isAuthoritative() || $kept->isResult($result);
    }
}
