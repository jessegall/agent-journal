<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectTransfer;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Generator;

#[Handles(CreateProjectTransferCommand::class)]
final readonly class CreateProjectTransferHandler extends CommandHandler
{
    /**
     * The project's new transfer, whose preview its job makes after the commit.
     *
     * @param  CreateProjectTransferCommand  $command
     * @param  Project  $project
     * @param  CreateProjectTransferData  $data
     * @return Generator<int, PreviewProjectTransfer, mixed, ProjectTransfer>
     */
    public function handle(
        CreateProjectTransferCommand $command,
        Project $project,
        CreateProjectTransferData $data,
    ): Generator {
        $transfer = $project->createTransfer($data);

        yield new PreviewProjectTransfer($command->projectId, $transfer->id);

        return $transfer;
    }
}
