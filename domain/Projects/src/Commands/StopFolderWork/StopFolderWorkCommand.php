<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StopFolderWork;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\FolderWorkData;

/**
 * Stops a shell command the current agent started in its folder on the user's machine.
 *
 * @extends ProjectCommand<FolderWorkData>
 */
#[InternalCommand]
final readonly class StopFolderWorkCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $workId) {}
}
