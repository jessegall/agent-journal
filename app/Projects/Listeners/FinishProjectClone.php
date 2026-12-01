<?php

declare(strict_types=1);

namespace App\Projects\Listeners;

use App\Accounts\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Contracts\Events\Listener;
use App\Hosts\Contracts\HostInstructionAnswerEvent;
use App\Hosts\Enums\HostInstructionStatus;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\Payloads\HostContainerRunResultsPayload;
use App\Models\Hosts\HostInstruction;
use App\Projects\Commands\FinishProjectImport\FinishProjectImportCommand;
use App\Projects\Enums\ProjectCloneResult;
use App\Projects\ProjectImportRuns;

/**
 * A journal host's answer to an import's clone finishes the import with the result the helper printed; a run the host
 * refused or never answered in time finishes it as a network failure, to be tried again.
 */
final readonly class FinishProjectClone implements Listener
{
    private const string TRUSTED_ENTRY = 'project imports';

    public function __construct(private JournalCommands $commands) {}

    public function handle(HostInstructionAnswerEvent $fact): void
    {
        if ($fact->type !== HostInstructionType::RunContainers) {
            return;
        }

        $instruction = HostInstruction::query()->findOrFail($fact->instructionId);

        ProjectImportRuns::importOf($instruction->idempotency_key)->forAll(function (array $import) use ($instruction) {
            [$importId, $attempt] = $import;

            $results = $instruction->status === HostInstructionStatus::Done
                ? HostContainerRunResultsPayload::from($instruction->answerFacts())->results
                : [];

            $printed = $results === [] ? '' : $results[0]->stdout;

            $this->commands->runAsJournal(
                CommandEntry::HostControl,
                self::TRUSTED_ENTRY,
                new FinishProjectImportCommand($importId, $attempt, ProjectCloneResult::fromPrinted($printed)),
            );
        });
    }
}
