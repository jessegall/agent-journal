<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ReturnToolkitBuild;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Puts a build back in the queue, as another worker builds an image it needs or its own worker is told to stop.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class ReturnToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public int $attemptNumber,
        public BuildWorker $worker,
    ) {}
}
