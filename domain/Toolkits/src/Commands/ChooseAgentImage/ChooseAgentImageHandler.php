<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ChooseAgentImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Commands\Concerns\ChoosesAgentImage;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(ChooseAgentImageCommand::class)]
final readonly class ChooseAgentImageHandler extends CommandHandler
{
    use ChoosesAgentImage;

    /**
     * Puts the image in place of one chosen for the agent before.
     *
     * @param  ChooseAgentImageCommand  $command
     * @param  ToolkitImage  $image
     * @param  Actor  $agentActor
     * @return ToolkitImage
     */
    public function handle(ChooseAgentImageCommand $command, ToolkitImage $image, Actor $agentActor): ToolkitImage
    {
        $this->chooseImage($image, $agentActor);

        return $image;
    }
}
