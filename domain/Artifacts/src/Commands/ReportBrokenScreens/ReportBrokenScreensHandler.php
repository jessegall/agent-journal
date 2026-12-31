<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReportBrokenScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Models\Artifact;

#[Handles(ReportBrokenScreensCommand::class)]
final readonly class ReportBrokenScreensHandler extends CommandHandler
{
    /**
     * Has the artifact say it.
     */
    public function handle(Artifact $artifact, BrokenScreensData $data): void
    {
        $artifact->announceLeftBroken($data);
    }
}
