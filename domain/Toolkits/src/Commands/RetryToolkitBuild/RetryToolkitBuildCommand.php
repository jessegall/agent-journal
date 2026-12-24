<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RetryToolkitBuild;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Queues a build again after it failed, was interrupted or left tools out, or joins the attempt already under way.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class RetryToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public RetryToolkitBuildData $data,
    ) {}
}
