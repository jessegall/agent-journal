<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RetryToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Generator;

#[Handles(RetryToolkitBuildCommand::class)]
final readonly class RetryToolkitBuildHandler extends CommandHandler
{
    /**
     * Queues the build again with a worker job, or leaves it with the attempt it already has.
     *
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(ToolkitBuild $build, RetryToolkitBuildData $data): Generator
    {
        if ($build->retry($data)) {
            yield new RunToolkitBuild($build->id, $build->version);
        }

        return $build;
    }
}
