<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(UpdateToolkitImageCommand::class)]
final readonly class UpdateToolkitImageHandler extends CommandHandler
{
    /**
     * Saves the changes to the image.
     */
    public function handle(ToolkitImage $image, UpdateToolkitImageData $data): ToolkitImage
    {
        $image->updateWith($data);

        return $image;
    }
}
