<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestoreProjectLeftover;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Resources\ProjectResource;

/**
 * Restores the newest backup of a deleted project as a new project with its own ids; its folders are connected anew.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::Record)]
final readonly class RestoreProjectLeftoverCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ProjectLeftover::class)]
        public string $leftoverId,
    ) {}
}
