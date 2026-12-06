<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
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
            $receipt = $this->parse($running->command, $output);
        } catch (ProjectFolderReceiptMissing|JsonException $failure) {
            throw RoutineActionFailed::withCode('project_receipt_missing', $failure);
        }

        return ActionResult::returned($receipt);
    }

    private function parse(ProjectCommandInput $command, string $output): ProjectCloneReceiptData|GitObservationReceiptData
    {
        if (preg_match('/^RECEIPT (\{.*\})$/m', $output, $line) !== 1) {
            throw ProjectFolderReceiptMissing::forOperation($command->operationId);
        }

        $type = $command->isClone() ? ProjectCloneReceiptData::class : GitObservationReceiptData::class;
        $receipt = $type::from($line[1]);

        if ($receipt->operationId !== $command->operationId) {
            throw ProjectFolderReceiptMissing::forOperation($command->operationId);
        }

        return $receipt;
    }
}
