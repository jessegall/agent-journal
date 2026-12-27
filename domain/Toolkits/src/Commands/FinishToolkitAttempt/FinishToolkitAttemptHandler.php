<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\FinishToolkitAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(FinishToolkitAttemptCommand::class)]
final readonly class FinishToolkitAttemptHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Ends the attempt while the worker holds it, and hands the outcome to the images whose Build waits for it; from
     * anyone else it changes nothing.
     */
    public function handle(FinishToolkitAttemptCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $held = $build->attemptHeldBy($command->worker, $command->attemptNumber, $this->catalogue->digest());

        foreach ($held as $attempt) {
            $build->finish($attempt, $command->end);

            $this->handOver($build);
        }

        return $build;
    }

    /**
     * Gives the outcome of the build to each image that waits for it.
     */
    private function handOver(ToolkitBuild $build): void
    {
        foreach (ToolkitImage::query()->awaitingSelection($build->selection_digest)->get() as $image) {
            $image->takeBuildOutcome($build->status, $build->manifest->keys());
        }
    }
}
