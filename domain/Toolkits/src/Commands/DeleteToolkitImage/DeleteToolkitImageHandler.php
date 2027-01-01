<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeleteToolkitImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentLimitReader;
use Domain\Toolkits\Support\ToolkitChoiceReader;

#[Handles(DeleteToolkitImageCommand::class)]
final readonly class DeleteToolkitImageHandler extends CommandHandler
{
    public function __construct(private ToolkitChoiceReader $choices, private AgentLimitReader $limits) {}

    /**
     * Deletes the image once nothing picks it.
     *
     * @param  DeleteToolkitImageCommand  $command
     * @param  Actor  $actor
     * @param  ToolkitImage  $image
     *
     * @throws ToolkitRefused
     */
    public function handle(DeleteToolkitImageCommand $command, Actor $actor, ToolkitImage $image): void
    {
        $this->assertUnused($command->imageId);

        $image->remove($this->limits->onImage($actor, $image->id, []));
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
