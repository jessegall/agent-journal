<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\BuildToolkitImage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentActorType;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\Concerns\StartsImageBuild;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

/**
 * Starts the image's builds and records the agent's wait for them.
 */
#[Handles(BuildToolkitImageCommand::class)]
final readonly class BuildToolkitImageHandler extends CommandHandler
{
    use StartsImageBuild;

    public function __construct(
        private ToolkitManifestReader $manifests,
        private ToolkitChoiceReader $choices,
        private BuildTargetResolver $targets,
        private AgentActorType $agents,
    ) {}

    /**
     * Builds the image's toolkits as they are now.
     *
     * @param  BuildToolkitImageCommand  $command
     * @param  Actor  $actor
     * @param  ToolkitImage  $image
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, ToolkitImageResource>
     */
    public function handle(BuildToolkitImageCommand $command, Actor $actor, ToolkitImage $image): Generator
    {
        $requesterId = Option::when($this->agents->includes($actor), $actor->actorId());

        yield from $this->startBuildOf($image, $requesterId);

        $receipt = $image->asResource();

        foreach ($requesterId as $actorId) {
            $digest = $image->build_digest->get();

            if ($image->hasBuildWait($actorId, $digest)) {
                return $receipt->additional(['isBuildAwaited' => true]);
            }
        }

        return $receipt;
    }
}
