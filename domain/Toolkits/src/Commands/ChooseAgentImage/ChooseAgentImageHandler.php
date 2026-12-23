<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ChooseAgentImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageChoice;

#[Handles(ChooseAgentImageCommand::class)]
final readonly class ChooseAgentImageHandler extends CommandHandler
{
    /**
     * Puts the image in place of one chosen for the agent before.
     */
    public function handle(ChooseAgentImageCommand $command, ToolkitImage $image, Actor $agentActor): ToolkitImage
    {
        ToolkitImageChoice::query()->forActor($agentActor)->delete();

        $image->chooseFor($agentActor);

        return $image;
    }
}
