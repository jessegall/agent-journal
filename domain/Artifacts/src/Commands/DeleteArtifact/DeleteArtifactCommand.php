<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeleteArtifact;

use App\Engine\Bus\Attributes\Target;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Deletes an artifact with its versions.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class DeleteArtifactCommand extends ArtifactCommand
{
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
    ) {}
}
