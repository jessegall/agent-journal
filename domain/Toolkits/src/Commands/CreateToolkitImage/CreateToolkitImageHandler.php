<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(CreateToolkitImageCommand::class)]
final readonly class CreateToolkitImageHandler extends CommandHandler
{
    /**
     * Makes the image, not built yet.
     */
    public function handle(Actor $actor, CreateToolkitImageData $data): ToolkitImage
    {
        return ToolkitImage::create($actor, $data);
    }
}
