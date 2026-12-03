<?php

declare(strict_types=1);

namespace App\Processes\Commands\RetryProcessRun;

use App\Access\Dtos\Admission;
use App\Access\Dtos\AdmissionRefusal;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\ProcessAdministration;
use Generator;

#[AtomicChildren('A refused admission and its reason commit with the process request.')]
final readonly class RetryProcessRunHandler implements CommandHandler
{
    public function __construct(
        private ProcessAdministration $administration,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, RecordProcessRunCommand, Admission, string|ProcessRefusalData>
     *
     * @throws RetryRefused
     */
    public function handle(RetryProcessRunCommand $command): Generator
    {
        $lost = ProcessRun::query()->acrossActors()->whereKey($command->runId)->sole();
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

        $context = new ExecutionContext($lost->dialect, $lost->working_folder, $lost->working_folder);
        $admission = yield new RecordProcessRunCommand($command->line, $context, $command->requestKey);
        $refusal = $admission->decision;

        if ($refusal instanceof AdmissionRefusal) {
            return ProcessRefusalData::fromAdmissionRefusal($refusal, $this->texts);
        }

        return $admission->runId();
    }
}
