<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordToolkitAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(RecordToolkitAttemptCommand::class)]
final readonly class RecordToolkitAttemptHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Records the worker's report on the build under the release installed now, and hands the end of the build to each
     * image whose Build waits for it.
     */
    public function handle(ToolkitBuild $build, AttemptObservation $observation): ToolkitBuild
    {
        $build->record($observation, $this->catalogue->digest());

        foreach (ToolkitImage::query()->awaitingSelection($build->selection_digest)->get() as $image) {
            $image->takeBuildOutcome($build->status, $build->manifest->keys());
        }

        return $build;
    }
}
