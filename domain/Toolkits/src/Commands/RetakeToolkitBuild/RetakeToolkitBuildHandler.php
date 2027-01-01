<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RetakeToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Generator;

#[Handles(RetakeToolkitBuildCommand::class)]
final readonly class RetakeToolkitBuildHandler extends CommandHandler
{
    /**
     * Queues the build with a worker job, unless it was taken up often enough already.
     *
     * @param  RetakeToolkitBuildCommand  $command
     * @param  ToolkitBuild  $build
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(RetakeToolkitBuildCommand $command, ToolkitBuild $build): Generator
    {
        if ($build->retake()) {
            yield new RunToolkitBuild($command->buildId, $build->version);
        }

        return $build;
    }
}
