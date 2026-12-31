<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentProgramReader;

/**
 * Gives the images of a build its outcome.
 */
trait HandsBuildToImages
{
    use AnswersAgentProgram;

    /**
     * Gives the outcome of the build to each image that waits for it, and answers for those made for a program. A ready
     * image whose build was cut off for good needs a new one.
     */
    private function handOver(ToolkitBuild $build, AgentProgramReader $agents): void
    {
        foreach (ToolkitImage::query()->awaitingSelection($build->selection_digest)->get() as $image) {
            $image->takeOutcomeOf($build);

            $this->answerProgramOf($image, $agents);
        }

        if ($build->status->isNot(BuildStatus::Interrupted)) {
            return;
        }

        foreach (ToolkitImage::query()->builtFrom($build->selection_digest)->get() as $image) {
            $image->markOutdated();
        }
    }
}
