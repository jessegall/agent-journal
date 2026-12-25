<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitImage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Renames an image or changes its toolkits, without building it.
 *
 * @extends Command<ToolkitImageResource>
 */
#[PageCommand]
#[Policy(ToolkitImage::class, Authorize::Update)]
final readonly class UpdateToolkitImageCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public UpdateToolkitImageData $data,
    ) {}
}
