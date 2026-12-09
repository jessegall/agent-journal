<?php

declare(strict_types=1);

namespace App\Processes\Commands\RetryProcessRun;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

#[Atomic]

final readonly class RetryProcessRunHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, RecordedProcessRunData, ProcessRun|ProcessRefusalData>
     *
     * @throws RetryRefused
     */
    public function handle(RetryProcessRunCommand $command): Generator
    {
        $lost = $this->run->resolve();

        $this->assertCanRetry($command, $lost);

        $result = yield from $this->childResult(new RecordProcessRunCommand(
            line: $command->line,
            dialect: $lost->dialect,
            folder: $lost->working_folder,
            requestKey: $command->requestKey,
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
