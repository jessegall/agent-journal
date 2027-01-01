<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveArtifactFiles;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Models\Artifact;

/**
 * Takes room for the files that are being published.
 *
 * @extends ArtifactCommand<list<string>>
 */
final readonly class ReserveArtifactFilesCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  list<HeldUpload>  $files
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public array $files,
    ) {}
}
