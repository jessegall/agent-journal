<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SealToolkitBuild;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Data\SealData;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Gives a published image without a seal the image and seal it has now.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class SealToolkitBuildCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public SealData $data,
    ) {}
}
