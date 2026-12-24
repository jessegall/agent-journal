<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UndoTaskProjects;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\TaskProjectChoice;

/**
 * Takes back the projects a user chose for older tasks at once.
 *
 * @extends TaskCommand<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UndoTaskProjectsCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(TaskProjectChoice::class)]
        public string $choiceId,
    ) {}
}
