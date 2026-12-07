<?php

declare(strict_types=1);

namespace App\Processes\Commands\RetryProcessRun;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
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
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RetryProcessRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, RecordedProcessRunData, string|ProcessRefusalData>
     *
     * @throws RetryRefused
     */
    public function handle(RetryProcessRunCommand $command): Generator
    {
        $lost = $this->run->resolve();

        $this->assertCanRetry($command, $lost);

        $result = yield from Child::result(new RecordProcessRunCommand(
            line: $command->line,
            dialect: $lost->dialect,
            folder: $lost->working_folder,
            requestKey: $command->requestKey,
        ));

        $outcome = $result->outcome;

        if ($this->isProcessRefusalData($outcome)) {
            return $outcome;
        }

        return $outcome->runId;
    }

    private function assertCanRetry(RetryProcessRunCommand $command, ProcessRun $lost): void
    {
        if ($lost->lifecycle !== LifecycleStatus::Lost) {
            $lostId = $lost->id;

            throw RetryRefused::notLost($lostId);
        }

        if (! $this->hasMatchingSource($lost, $command)) {
            throw RetryRefused::otherLine($lost->id);
        }
    }

    /** @phpstan-assert-if-true ProcessRefusalData $outcome */
    private function isProcessRefusalData(mixed $outcome): bool
    {
        return $outcome instanceof ProcessRefusalData;
    }

    private function hasMatchingSource(
        \App\Processes\Models\ProcessRun $lost,
        \App\Processes\Commands\RetryProcessRun\RetryProcessRunCommand $command,
    ): bool
    {
        return (bool) (hash_equals($lost->source_digest, hash('sha256', $command->line)));
    }
}
