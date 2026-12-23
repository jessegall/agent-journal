<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ChooseAgentImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * Has an agent start on the image, whatever its profile picks.
 *
 * @extends Command<ToolkitImageResource>
 */
final readonly class ChooseAgentImageCommand extends Command
{
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        #[Target(Actor::class)]
        public string $agentActorId,
    ) {}
}
