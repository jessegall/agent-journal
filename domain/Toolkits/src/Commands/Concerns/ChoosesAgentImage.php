<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Puts an agent on an image, in place of one chosen for it before.
 */
trait ChoosesAgentImage
{
    /**
     * Has the agent start on the image; refused while the image has no good build.
     */
    private function chooseImage(ToolkitImage $image, Actor $agent): void
    {
        foreach (ToolkitImage::query()->chosenFor($agent->actorId())->get() as $previous) {
            $previous->forgetChoiceOf($agent);
        }

        $image->chooseFor($agent);
    }
}
