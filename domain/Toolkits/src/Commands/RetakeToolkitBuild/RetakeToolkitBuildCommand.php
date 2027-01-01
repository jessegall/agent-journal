<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RetakeToolkitBuild;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Queues an interrupted build once more because an image in use still needs it.
 *
 * @extends Command<ToolkitBuildResource>
 */
final readonly class RetakeToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
    ) {}
}
