<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveArtifactFile;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactFileResource;

/**
 * Takes room for a file that is being published.
 *
 * @extends ArtifactCommand<ArtifactFileResource>
 */
final readonly class ReserveArtifactFileCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  string  $digest
     * @param  int  $size
     * @param  ArtifactFileType  $type
     * @param  Option<string>  $uploadId  the upload its bytes came from
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public string $digest,
        public int $size,
        public ArtifactFileType $type,
        public Option $uploadId = new None(),
    ) {}
}
