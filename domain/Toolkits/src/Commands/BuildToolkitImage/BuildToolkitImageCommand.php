<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Builds an image's toolkits as they are now; agents keep its last good build until this one is ready.
 *
 * @extends Command<ToolkitImageResource>
 */
#[PageCommand]
#[Policy(ToolkitImage::class, Authorize::Read)]
final readonly class BuildToolkitImageCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
    ) {}
}
