<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\AskToPlay;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\PlayAsk;
use Domain\Artifacts\Models\Artifact;

/**
 * A person presses Play on a version, from a page at one address, to play it at the door's.
 *
 * @extends ArtifactCommand<PlayAsk>
 */
final readonly class AskToPlayCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $version,
        public string $journalOrigin,
        public string $doorOrigin,
    ) {}
}
