<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\WriteFolderFile;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\WriteFolderFileData;

/**
 * Writes a file in the current agent's folder and gives its new version.
 *
 * @extends ProjectCommand<array{version: string}>
 */
#[InternalCommand]
final readonly class WriteFolderFileCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public WriteFolderFileData $data) {}
}
