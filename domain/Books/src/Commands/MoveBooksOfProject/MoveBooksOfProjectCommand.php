<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBooksOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Books\Commands\BookCommand;
use Domain\Projects\Models\Project;

/**
 * Takes every book out of a project that was joined to another.
 *
 * @extends BookCommand<null>
 */
#[InternalCommand]
final readonly class MoveBooksOfProjectCommand extends BookCommand
{
    public function __construct(
        public string $projectId,
        #[Target(Project::class)]
        public string $destinationId,
    ) {}
}
