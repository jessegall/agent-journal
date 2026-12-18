<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RepairToolkitBuild;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Queues a build again because Docker no longer holds the image it published.
 *
 * @extends Command<ToolkitBuildResource>
 */
final readonly class RepairToolkitBuildCommand extends Command
{
    /**
     * @param  string  $buildId
     * @param  string  $missingDigest  the digest of the image that is gone
     */
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public string $missingDigest,
    ) {}
}
