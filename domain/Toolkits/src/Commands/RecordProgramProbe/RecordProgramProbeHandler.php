<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordProgramProbe;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(RecordProgramProbeCommand::class)]
final readonly class RecordProgramProbeHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Keeps the check while the worker holds the build's active attempt; from anyone else it changes nothing.
     */
    public function handle(RecordProgramProbeCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $held = $build->attemptHeldBy($command->worker, $command->attemptNumber, $this->catalogue->digest());

        foreach ($held as $attempt) {
            $build->recordProbe($attempt, $command->probe);
        }

        return $build;
    }
}
