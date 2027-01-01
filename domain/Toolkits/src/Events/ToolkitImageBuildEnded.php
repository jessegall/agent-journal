<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ImageBuildFailureData;

/**
 * The image's builds ended for the agents that asked for them.
 */
final readonly class ToolkitImageBuildEnded implements BusMessage
{
    /**
     * @param  string  $imageId
     * @param  string  $imageName
     * @param  list<string>  $actorIds
     * @param  Option<ImageBuildFailureData>  $failure
     */
    public function __construct(
        public string $imageId,
        public string $imageName,
        public array $actorIds,
        public Option $failure = new None(),
    ) {}
}
