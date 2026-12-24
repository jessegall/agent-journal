<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChooseProjectTransfer;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Resources\ProjectTransferResource;

/**
 * Moves one file of a transfer's preview, or leaves it out; the machine's script moves the chosen files.
 *
 * @extends ProjectCommand<ProjectTransferResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class ChooseProjectTransferCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectTransfer::class)]
        public string $transferId,
        public ChooseProjectTransferData $data,
    ) {}
}
