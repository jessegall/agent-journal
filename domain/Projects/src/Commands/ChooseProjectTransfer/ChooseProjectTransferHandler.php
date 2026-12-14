<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChooseProjectTransfer;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;

#[Handles(ChooseProjectTransferCommand::class)]
final readonly class ChooseProjectTransferHandler extends CommandHandler
{
    /**
     * The transfer with the file chosen or left out.
     */
    public function handle(
        ChooseProjectTransferCommand $command,
        Project $project,
        ChooseProjectTransferData $data,
    ): ProjectTransfer {
        $transfer = $project->getTransfer($command->transferId);

        $transfer->choose($project, $data);

        return $transfer;
    }
}
