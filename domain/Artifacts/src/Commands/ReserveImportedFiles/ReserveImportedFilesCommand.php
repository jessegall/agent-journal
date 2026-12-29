<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveImportedFiles;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\HeldUpload;

/**
 * Takes room for the files of a design system that is being brought in, before there is an artifact.
 *
 * @extends ArtifactCommand<list<string>>
 */
final readonly class ReserveImportedFilesCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<HeldUpload>  $files
     */
    public function __construct(public array $files) {}
}
