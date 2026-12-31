<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\MarkImageOutdated;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Has a ready image say it needs a new build, as its toolkits could not be built on a driver's new image.
 *
 * @extends Command<ToolkitImageResource>
 */
final readonly class MarkImageOutdatedCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
    ) {}
}
