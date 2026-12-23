<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartFolderWork;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\FolderWorkData;

/**
 * Starts a shell command in the current agent's folder on the user's machine.
 *
 * @extends ProjectCommand<FolderWorkData>
 */
#[InternalCommand]
final readonly class StartFolderWorkCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $line) {}
}
