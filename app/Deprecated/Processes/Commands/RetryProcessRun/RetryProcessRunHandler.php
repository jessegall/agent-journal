<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RetryProcessRun;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Data\RecordedProcessRunData;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Exceptions\RetryRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Generator;
use App\Deprecated\Processes\Commands\RetryProcessRun\RetryProcessRunCommand;

/**
 * @deprecated
 */
#[Atomic]

final readonly class RetryProcessRunHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, RecordedProcessRunData, ProcessRun|ProcessRefusalData>
     *
     * @throws RetryRefused
     */
    public function handle(RetryProcessRunCommand $command): Generator
    {
        $lost = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        $this->assertCanRetry($command, $lost);

        $result = yield from $this->childResult(new RecordProcessRunCommand(
            line: $command->line,
            dialect: $lost->dialect,
            folder: $lost->working_folder,
            requestKey: $command->requestKey,
            projectSelectionKey: $command->projectSelectionKey,
        ));

        $outcome = $result->outcome;

        if ($this->isProcessRefusalData($outcome)) {
            return $outcome;
        }

        return ProcessRunResolver::one($outcome->runId)->resolve();
    }

    private function assertCanRetry(RetryProcessRunCommand $command, ProcessRun $lost): void
    {
        $lostId = $lost->id;

        if ($lost->lifecycle !== LifecycleStatus::Lost) {
            throw RetryRefused::notLost($lostId);
        }

        if (! $this->hasMatchingSource($lost, $command)) {
            throw RetryRefused::otherLine($lostId);
        }
    }

    /** @phpstan-assert-if-true ProcessRefusalData $outcome */
    private function isProcessRefusalData(mixed $outcome): bool
    {
        return $outcome instanceof ProcessRefusalData;
    }

    private function hasMatchingSource(
        ProcessRun $lost,
        RetryProcessRunCommand $command,
    ): bool {
        return (bool) (hash_equals($lost->source_digest, hash('sha256', $command->line)));
    }
}
