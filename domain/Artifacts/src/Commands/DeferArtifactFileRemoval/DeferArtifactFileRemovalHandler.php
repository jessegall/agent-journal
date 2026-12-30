<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeferArtifactFileRemoval;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactFileRemoval;

#[Handles(DeferArtifactFileRemovalCommand::class)]
final readonly class DeferArtifactFileRemovalHandler extends CommandHandler
{
    /**
     * Owes the removal.
     */
    public function handle(DeferArtifactFileRemovalCommand $command): void
    {
        ArtifactFileRemoval::defer($command->digest);
    }
}
