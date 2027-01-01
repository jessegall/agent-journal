<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\CreateArtifact;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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

    /**
     * @param  CreateArtifactData  $data
     * @param  Option<string>  $system  the design system it is to be made with, when one is named
     * @param  list<string>  $inProgress  the names of the screens the maker works on from here, or * for all
     */
    public function __construct(
        public CreateArtifactData $data,
        public Option $system = new None(),
        public array $inProgress = [],
    ) {}
}
