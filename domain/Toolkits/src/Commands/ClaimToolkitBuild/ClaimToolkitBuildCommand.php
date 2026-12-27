<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ClaimToolkitBuild;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Has a worker claim a queued build, which starts the build's next attempt.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class ClaimToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public int $queuedVersion,
        public BuildWorker $worker,
    ) {}
}
