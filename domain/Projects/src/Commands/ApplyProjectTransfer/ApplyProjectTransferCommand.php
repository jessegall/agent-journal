<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ApplyProjectTransfer;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Resources\ProjectTransferResource;

/**
 * Sends the files the owner chose into a copy of the project's current files, which the project uses once they arrived;
 * the work runs after the commit, and the same files chosen again change nothing.
 *
 * @extends ProjectCommand<ProjectTransferResource>
 */
final readonly class ApplyProjectTransferCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectTransfer::class)]
        public string $transferId,
        public ApplyProjectTransferData $data,
    ) {}
}
