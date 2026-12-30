<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SettleArtifactFileRemovals;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactFileRemoval;

#[Handles(SettleArtifactFileRemovalsCommand::class)]
final readonly class SettleArtifactFileRemovalsHandler extends CommandHandler
{
    /**
     * Ends it.
     */
    public function handle(SettleArtifactFileRemovalsCommand $command): void
    {
        ArtifactFileRemoval::settle($command->digests);
    }
}
