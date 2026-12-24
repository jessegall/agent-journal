<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ApplyProjectTransfer;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(ApplyProjectTransferCommand::class)]
final readonly class ApplyProjectTransferHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * The transfer with its chosen files, moved by its job after the commit.
     *
     * @param  Project  $project
     * @param  ProjectTransfer  $transfer
     * @param  ApplyProjectTransferData  $data
     * @return Generator<int, BusMessage, mixed, ProjectTransfer>
     */
    public function handle(
        Project $project,
        ProjectTransfer $transfer,
        ApplyProjectTransferData $data,
    ): Generator {
        foreach ($project->startTransfer($transfer, $this->volumes->room(), $data) as $started) {
            yield from $started->jobOf($project);
        }

        return $transfer;
    }
}
