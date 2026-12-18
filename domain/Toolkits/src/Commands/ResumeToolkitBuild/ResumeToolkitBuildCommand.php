<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ResumeToolkitBuild;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Picks up a build whose worker is gone: one that was queued and never taken, or whose worker stopped halfway.
 *
 * @extends Command<ToolkitBuildResource>
 */
final readonly class ResumeToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
    ) {}
}
