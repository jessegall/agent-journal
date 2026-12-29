<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PauseArtifactLinks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactLinkLease;

#[Handles(PauseArtifactLinksCommand::class)]
final readonly class PauseArtifactLinksHandler extends CommandHandler
{
    /**
     * Runs the lease out.
     */
    public function handle(PauseArtifactLinksCommand $command): void
    {
        ArtifactLinkLease::pause($command->door);
    }
}
