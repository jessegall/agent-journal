<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Support\DockerLogText;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Project\Routines\Actions\Data\ReadProjectReceipt;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use Illuminate\Validation\ValidationException;
use JsonException;

final readonly class HandleReadProjectReceipt
{
    public function __construct(private DockerApi $docker, private InspectTemporaryContainer $inspection) {}

    public function run(ReadProjectReceipt $action): ActionResult
    {
        $running = $action->running;
        $found = $this->inspection->inspect($running->container);
        $output = $this->docker->containerLogs($found->id);

        try {
            $receipt = $this->parse($running->command, DockerLogText::of($output));
        } catch (ProjectFolderReceiptMissing|JsonException|ValidationException $failure) {
            throw RoutineActionFailed::withCode('project_receipt_missing', $failure);
        }

        return ActionResult::returned($receipt);
    }

    private function parse(
        ProjectCommandInput $command,
        string $output,
    ): ProjectCloneReceiptData|GitObservationReceiptData {
        $hasReceipt = preg_match('/^RECEIPT (\{.*\})$/m', $output, $line) === 1;

        if (! $hasReceipt) {
            throw ProjectFolderReceiptMissing::forOperation($command->operationId);
        }

        $receipt = self::receiptOf($command, $line[1]);

        if ($this->namesDifferentOperation($receipt, $command)) {
            throw ProjectFolderReceiptMissing::forOperation($command->operationId);
        }

        return $receipt;
    }

    /**
     * The receipt the line holds: a clone's for a clone, else a Git observation's.
     */
    private static function receiptOf(ProjectCommandInput $command, string $json): ProjectCloneReceiptData|GitObservationReceiptData
    {
        if ($command->isClone()) {
            return ProjectCloneReceiptData::validateAndCreate(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
        }

        return GitObservationReceiptData::validateAndCreate(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    private function namesDifferentOperation(
        \App\Projects\Data\GitObservationReceiptData|\App\Projects\Data\ProjectCloneReceiptData $receipt,
        \App\Projects\Project\Routines\Data\ProjectCommandInput $command,
    ): bool
    {
        return $receipt->operationId !== $command->operationId;
    }
}
