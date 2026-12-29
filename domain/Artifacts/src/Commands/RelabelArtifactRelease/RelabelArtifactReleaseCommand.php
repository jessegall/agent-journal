<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RelabelArtifactRelease;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ReleaseLabelsData;
use Domain\Artifacts\Models\Artifact;

/**
 * Gives a copy under review the title and captions it goes out under.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class RelabelArtifactReleaseCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public string $releaseId,
        public ReleaseLabelsData $labels,
    ) {}
}
