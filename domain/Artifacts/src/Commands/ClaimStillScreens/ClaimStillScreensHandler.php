<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ClaimStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\ArtifactLimits;

#[Handles(ClaimStillScreensCommand::class)]
final readonly class ClaimStillScreensHandler extends CommandHandler
{
    /**
     * The most screens one container writes: every screen of a design or a report.
     */
    public const int BATCH_LIMIT = ArtifactLimits::SCREEN_LIMIT;

    /**
     * Claims them.
     */
    public function handle(ClaimStillScreensCommand $command): void
    {
        ArtifactScreen::claim($command->actorId, $command->claimId, self::BATCH_LIMIT);
    }
}
