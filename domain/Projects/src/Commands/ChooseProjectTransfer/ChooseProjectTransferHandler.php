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
        Project $project,
        ProjectTransfer $transfer,
        ChooseProjectTransferData $data,
    ): ProjectTransfer {
        $transfer->choose($project, $data);

        return $transfer;
    }
}
