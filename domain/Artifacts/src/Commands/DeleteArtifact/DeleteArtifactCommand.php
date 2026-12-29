<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeleteArtifact;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Deletes an artifact with its versions.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Artifact::class, Authorize::Delete)]
final readonly class DeleteArtifactCommand extends ArtifactCommand
{
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
    ) {}
}
