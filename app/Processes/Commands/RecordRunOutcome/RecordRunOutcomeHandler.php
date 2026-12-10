<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunOutcome;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Records the result under the attempt's own lock: the first authoritative result wins over loss evidence that arrives
 * with it or after it; a signed result corrects a provisional Unknown in place; and a second authoritative result that
 * disagrees is refused and kept as a conflict.
 */
final readonly class RecordRunOutcomeHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordRunOutcomeCommand $command): void
    {
        $run = $this->run->resolve();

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
