<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ResumeToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Generator;

#[Handles(ResumeToolkitBuildCommand::class)]
final readonly class ResumeToolkitBuildHandler extends CommandHandler
{
    /**
     * Gives the build a worker job when it waits for a worker after this.
     *
     * @param  ResumeToolkitBuildCommand  $command
     * @param  ToolkitBuild  $build
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(ResumeToolkitBuildCommand $command, ToolkitBuild $build): Generator
    {
        if ($build->resume()) {
            yield new RunToolkitBuild($command->buildId, $build->version);
        }

        return $build;
    }
}
