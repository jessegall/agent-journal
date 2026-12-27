<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\FinishToolkitAttempt;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Dto\AttemptEnd;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Ends a worker's attempt at a build.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class FinishToolkitAttemptCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public int $attemptNumber,
        public BuildWorker $worker,
        public AttemptEnd $end,
    ) {}
}
