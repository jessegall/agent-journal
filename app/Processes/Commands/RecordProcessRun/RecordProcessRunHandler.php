<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Access\Contracts\ShellAdmission;
use App\Access\Dtos\AccessAdmissionResultRefusal;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\AdmittedProcessRunData;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Dtos\ExecutionContext;

final readonly class RecordProcessRunHandler implements CommandHandler
{
    public function __construct(private ShellAdmission $admissions, private AgentTextRenderer $texts) {}

    public function handle(RecordProcessRunCommand $command): RecordedProcessRunData
    {
        $folder = $command->folder;

        $context = new ExecutionContext($command->dialect, $folder, $folder);
        $admission = $this->admissions->admit($command->line, $context->dialect, $context, $command->requestKey);
        $decision = $admission->decision;

        if ($this->isAccessAdmissionResultRefusal($decision)) {
            return RecordedProcessRunData::from([
                'outcome' => ProcessRefusalData::fromAdmissionRefusal($decision, $this->texts),
            ]);
        }

        $run = AdmittedProcessRunData::from(['runId' => $admission->runId()]);

        return RecordedProcessRunData::from(['outcome' => $run]);
    }

    /** @phpstan-assert-if-true AccessAdmissionResultRefusal $decision */
    private function isAccessAdmissionResultRefusal(mixed $decision): bool
    {
        return $decision instanceof AccessAdmissionResultRefusal;
    }
}
