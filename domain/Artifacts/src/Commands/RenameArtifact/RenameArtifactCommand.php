<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RenameArtifact;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Gives an artifact another title.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(Artifact::class, Authorize::Update)]
final readonly class RenameArtifactCommand extends ArtifactCommand
{
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public RenameArtifactData $data,
    ) {}
}
