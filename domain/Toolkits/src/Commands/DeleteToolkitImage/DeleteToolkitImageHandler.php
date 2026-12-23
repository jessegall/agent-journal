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
     * @throws ToolkitRefused
     */
    public function handle(ToolkitImage $image): void
    {
        $this->assertUnused($image);

        $image->delete();
    }

    /**
     * Refuses an image a profile still picks, naming each.
     *
     * @throws ToolkitRefused
     */
    private function assertUnused(ToolkitImage $image): void
    {
        $users = $this->choices->usersOfImage($image->id);

        if ($users !== []) {
            throw ToolkitRefused::imageInUse($users);
        }
    }
}
