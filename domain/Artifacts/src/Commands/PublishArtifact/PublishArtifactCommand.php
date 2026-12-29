<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PublishArtifact;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Gives an artifact a new version from files whose bytes are kept already.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
final readonly class PublishArtifactCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  int  $basedOn  the version the changes were made on; 0 for the first
     * @param  list<StagedFile>  $files
     * @param  list<string>  $removed
     * @param  string  $change
     * @param  list<ScreenPlan>  $screens
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $basedOn,
        public array $files,
        public array $removed,
        public string $change,
        public array $screens,
    ) {}
}
