<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentLimitReader;
use Spatie\LaravelData\Optional;

#[Handles(UpdateToolkitImageCommand::class)]
final readonly class UpdateToolkitImageHandler extends CommandHandler
{
    public function __construct(private AgentLimitReader $limits) {}

    /**
     * Saves the changes to the image.
     */
    public function handle(Actor $actor, ToolkitImage $image, UpdateToolkitImageData $data): ToolkitImage
    {
        $named = $data->toolkits instanceof Optional ? $image->toolkits : $data->toolkits;
        $limit = $this->limits->onImage($actor, $image->id, $named);

        $image->updateWith($data, $limit);

        return $image;
    }
}
