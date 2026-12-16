<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RepairToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Generator;

#[Handles(RepairToolkitBuildCommand::class)]
final readonly class RepairToolkitBuildHandler extends CommandHandler
{
    /**
     * Queues the build with a worker job, unless it publishes another image by now.
     *
     * @param  RepairToolkitBuildCommand  $command
     * @param  ToolkitBuild  $build
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(RepairToolkitBuildCommand $command, ToolkitBuild $build): Generator
    {
        if ($build->repair($command->missingDigest)) {
            yield new RunToolkitBuild($command->buildId, $build->version);
        }

        return $build;
    }
}
