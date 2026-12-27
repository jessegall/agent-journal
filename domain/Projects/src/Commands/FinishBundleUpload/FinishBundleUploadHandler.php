<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\FinishBundleUpload;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Models\ProjectBundle;
use Generator;

/**
 * Queues verification of the assembled file on the server.
 */
#[Handles(FinishBundleUploadCommand::class)]
final readonly class FinishBundleUploadHandler extends CommandHandler
{
    /**
     * Indicates whether this reserved upload can finish, including an idempotent retry.
     *
     * @param  FinishBundleUploadCommand  $command
     * @param  ProjectBundle  $bundle
     * @return Generator<int, CheckProjectBundle, mixed, bool>
     */
    public function handle(FinishBundleUploadCommand $command, ProjectBundle $bundle): Generator
    {
        if ($bundle->source_run_id !== $command->runId) {
            return false;
        }

        if ($command->isRefused) {
            return $bundle->refuseUpload();
        }

        if ($bundle->queueVerification($command->reuse)) {
            yield new CheckProjectBundle($bundle->project_id, $bundle->id, $command->reuse);

            return true;
        }

        return $bundle->status->is(BundleStatus::Checking) || $bundle->status->is(BundleStatus::Ready);
    }
}
