<?php

declare(strict_types=1);

namespace App\Processes\Commands\RetryProcessRun;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\ProcessAdministration;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('A refused admission and its reason commit with the process request.')]
final readonly class RetryProcessRunHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ProcessAdministration $administration,

    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, RecordedProcessRunData, string|ProcessRefusalData>
     *
     * @throws RetryRefused
     */
    public function handle(RetryProcessRunCommand $command): Generator
    {
        $lost = $this->run->forAnyoneWithId($command->runId)->one()->resolve();
        $this->assertCanRetry($command, $lost);

        $result = (yield from Child::run(new RecordProcessRunCommand(
            $command->line,
            $lost->dialect,
            $lost->working_folder,
            $command->requestKey,
        )))->get();

        $outcome = $result->outcome;

        if ($outcome instanceof ProcessRefusalData) {
            return $outcome;
        }

        return $outcome->runId;
    }

    private function assertCanRetry(RetryProcessRunCommand $command, ProcessRun $lost): void
    {
        $actor = $command->dispatchedBy();

        if (! $this->administration->isGrantedToCaller() && ! $lost->isByActor($actor)) {
            throw RetryRefused::ofAnotherActor($lost->id);
        }

        if ($lost->lifecycle !== LifecycleStatus::Lost) {
            throw RetryRefused::notLost($lost->id);
        }

        if (! hash_equals($lost->source_digest, hash('sha256', $command->line))) {
            throw RetryRefused::otherLine($lost->id);
        }
    }
}
