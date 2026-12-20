<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Options\None;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StorageOperationStateData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Models\ProjectCheckout;

/**
 * Ends work on a project's files as its job does, with what its last step gave.
 */
trait EndsStorageWork
{
    /**
     * Saves how the work stands with the result of a step.
     */
    private function recordWork(
        string $projectId,
        string $operationId,
        StorageOperationStatus $status,
        StorageStepResultData $result,
        int $progress = 1,
    ): void {
        $state = StorageOperationStateData::from([
            'status' => $status,
            'progress' => $progress,
        ]);

        $data = UpdateStorageOperationData::new($state, $result);

        $this->dispatch(new UpdateStorageOperationCommand($projectId, $operationId, $data));
    }

    /**
     * Ends the work that prepares the checkout, so its actor can work in it.
     */
    private function confirmCheckout(ProjectCheckout $checkout, PreparedCheckoutData $prepared): void
    {
        $result = StorageStepResultData::ofPreparedCheckout($prepared, None::create());

        $this->recordWork($checkout->project_id, $checkout->operation_id, StorageOperationStatus::Done, $result);
    }
}
