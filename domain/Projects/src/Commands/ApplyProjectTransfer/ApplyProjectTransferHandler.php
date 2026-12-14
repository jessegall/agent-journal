<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ApplyProjectTransfer;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(ApplyProjectTransferCommand::class)]
final readonly class ApplyProjectTransferHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The transfer with its chosen files, moved by its job after the commit.
     *
     * @param  ApplyProjectTransferCommand  $command
     * @param  Project  $project
     * @param  ApplyProjectTransferData  $data
     * @return Generator<int, BusMessage, mixed, ProjectTransfer>
     */
    public function handle(
        ApplyProjectTransferCommand $command,
        Project $project,
        ApplyProjectTransferData $data,
    ): Generator {
        $transfer = $project->getTransfer($command->transferId);
        $installationId = $this->installation->value();
        $space = $this->disk->space();

        foreach ($project->startTransfer($transfer, $installationId, $space, $this->neededBytes, $data) as $started) {
            yield from $started->direction->jobFor($command->projectId, $started);
        }

        return $transfer;
    }
}
