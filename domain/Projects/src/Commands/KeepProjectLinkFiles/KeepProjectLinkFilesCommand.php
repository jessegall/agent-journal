<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\KeepProjectLinkFiles;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;

/**
 * Keeps a linked project's files on the machine of its link, where agents work through a program in a terminal.
 */
final readonly class KeepProjectLinkFilesCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
