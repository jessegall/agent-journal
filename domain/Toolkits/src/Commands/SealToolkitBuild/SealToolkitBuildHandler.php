<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SealToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(SealToolkitBuildCommand::class)]
final readonly class SealToolkitBuildHandler extends CommandHandler
{
    /**
     * Seals the build's published image.
     */
    public function handle(SealToolkitBuildCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $build->seal($command->data);

        return $build;
    }
}
