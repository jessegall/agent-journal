<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ReturnToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Generator;

#[Handles(ReturnToolkitBuildCommand::class)]
final readonly class ReturnToolkitBuildHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Ends the attempt while the worker holds it, and has the build taken up again a little later; from anyone else it
     * changes nothing.
     *
     * @param  ReturnToolkitBuildCommand  $command
     * @param  ToolkitBuild  $build
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(ReturnToolkitBuildCommand $command, ToolkitBuild $build): Generator
    {
        $held = $build->attemptHeldBy($command->worker, $command->attemptNumber, $this->catalogue->digest());

        foreach ($held as $attempt) {
            $build->returnFrom($attempt);

            yield RunToolkitBuild::later($build->id, $build->version);
        }

        return $build;
    }
}
