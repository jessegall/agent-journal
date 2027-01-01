<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactProgress;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Ends the mark of the screens of an artifact that are worked on.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
final readonly class EndArtifactProgressCommand extends ArtifactCommand
{
    /**
     * @param  string  $artifactId
     * @param  Option<int>  $version  only the mark set with this version; any mark when left out
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public Option $version = new None(),
    ) {}
}
