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

    /**
     * Gives the agent the image it has with a program of the built-in catalogue added, and builds it; what came of it
     * comes with AgentProgramAnswered. Refused unless the one who allowed it is a user who may change the agent.
     */
    public function addProgramFor(string $agentActorId, string $program, string $allowedByActorId): void;
}
