<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeleteToolkitImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;

#[Handles(DeleteToolkitImageCommand::class)]
final readonly class DeleteToolkitImageHandler extends CommandHandler
{
    public function __construct(private ToolkitChoiceReader $choices) {}

    /**
     * Deletes the image once nothing picks it.
     *
     * @param  DeleteToolkitImageCommand  $command
     * @param  ToolkitImage  $image
     *
     * @throws ToolkitRefused
     */
    public function handle(DeleteToolkitImageCommand $command, ToolkitImage $image): void
    {
        $this->assertUnused($command->imageId);

        $image->delete();
    }

    /**
     * Refuses an image a profile still picks, naming each.
     *
     * @param  string  $imageId
     *
     * @throws ToolkitRefused
     */
    private function assertUnused(string $imageId): void
    {
        $users = $this->choices->usersOfImage($imageId);

        if ($users !== []) {
            throw ToolkitRefused::imageInUse($users);
        }
    }
}
