<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectTransfer;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectTransferResource;

/**
 * Starts a transfer of files between the project's linked machine and the journal from the machine's file list; its
 * preview is made after the commit and nothing moves yet.
 *
 * @extends ProjectCommand<ProjectTransferResource>
 */
final readonly class CreateProjectTransferCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public CreateProjectTransferData $data,
    ) {}
}
