<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\CreateArtifact;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Makes an artifact with the next artifact number.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
final readonly class CreateArtifactCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateArtifactData $data,
    ) {}
}
