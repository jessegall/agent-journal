<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Toolkits;
use Domain\Toolkits\ImageFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The images of toolkits, as other domains reach them.
 *
 * @extends ResourceApi<ToolkitImageContract, ImageFilters>
 */
#[Scoped]
#[Bind(Toolkits\ToolkitsApi::class)]
interface ToolkitsApi extends ResourceApi
{
    /**
     * Has the agent start on the image, whatever its profile picks; refused while the image has no good build.
     */
    public function chooseImageFor(string $agentActorId, string $imageId): void;
}
