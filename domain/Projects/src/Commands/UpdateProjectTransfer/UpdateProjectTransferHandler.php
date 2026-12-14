<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectTransfer;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;

#[Handles(UpdateProjectTransferCommand::class)]
final readonly class UpdateProjectTransferHandler extends CommandHandler
{
    /**
     * The transfer with how far it is.
     */
    public function handle(
        UpdateProjectTransferCommand $command,
        Project $project,
        UpdateProjectTransferData $data,
    ): ProjectTransfer {
        $transfer = $project->getTransfer($command->transferId);

        $transfer->updateWith($project, $data);

        return $transfer;
    }
}
