<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ClaimStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactScreen;

#[Handles(ClaimStillScreensCommand::class)]
final readonly class ClaimStillScreensHandler extends CommandHandler
{
    /**
     * The most screens one container writes.
     */
    public const int BATCH_LIMIT = 10;

    /**
     * Claims them.
     */
    public function handle(ClaimStillScreensCommand $command): void
    {
        ArtifactScreen::claim($command->actorId, $command->claimId, self::BATCH_LIMIT);
    }
}
