<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordBuildStep;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(RecordBuildStepCommand::class)]
final readonly class RecordBuildStepHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Keeps the step while the worker holds the build's active attempt; from anyone else it changes nothing.
     */
    public function handle(RecordBuildStepCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $held = $build->attemptHeldBy($command->worker, $command->attemptNumber, $this->catalogue->digest());

        foreach ($held as $attempt) {
            $build->recordStep($attempt, $command->step);
        }

        return $build;
    }
}
