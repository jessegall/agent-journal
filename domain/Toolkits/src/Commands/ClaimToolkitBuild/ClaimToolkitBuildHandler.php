<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ClaimToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(ClaimToolkitBuildCommand::class)]
final readonly class ClaimToolkitBuildHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Starts the attempt of the first worker that claims the build at its version, under the release installed now.
     */
    public function handle(ClaimToolkitBuildCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $build->claim($command->worker, $command->queuedVersion, $this->catalogue->digest());

        return $build;
    }
}
