<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RetryToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(RetryToolkitBuildCommand::class)]
final readonly class RetryToolkitBuildHandler extends CommandHandler
{
    /**
     * Queues the build again, or leaves it with the attempt it already has.
     */
    public function handle(ToolkitBuild $build, ToolkitVersionData $data): ToolkitBuild
    {
        $build->retry($data);

        return $build;
    }
}
