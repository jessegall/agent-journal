<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentProgramReader;

/**
 * Ends the wait of an image made to give an agent a program, once its build ended.
 */
trait AnswersAgentProgram
{
    use ChoosesAgentImage;

    /**
     * Puts the agent on the image once it is ready, or raises why it cannot; while it builds nothing happens.
     *
     * @param  ToolkitImage  $image
     * @param  AgentProgramReader  $agents
     * @param  Option<string>  $failure  why the build cannot happen at all; none to go by the image's own status
     * @return void
     */
    private function answerProgramOf(
        ToolkitImage $image,
        AgentProgramReader $agents,
        Option $failure = new None(),
    ): void {
        if (! $image->is_program_awaited) {
            return;
        }

        if ($failure->isDefined()) {
            $image->answerProgram($failure);

            return;
        }

        if ($image->status->is(ImageStatus::Failed)) {
            $image->answerProgram(new Some($this->failureOf($image)));

            return;
        }

        if ($image->status->is(ImageStatus::Ready)) {
            $this->putAgentOn($image, $agents);
        }
    }

    /**
     * Has the agent start on the ready image, unless the user who allowed it may no longer change the agent.
     */
    private function putAgentOn(ToolkitImage $image, AgentProgramReader $agents): void
    {
        foreach ($image->program_actor_id as $agentActorId) {
            if (! $agents->isStillAllowed($agentActorId, $image->program_allowed_by)) {
                $image->answerProgram(new Some(__('toolkits.refused.may_not_change_agent')));

                return;
            }

            if (! $agents->hasAll($agentActorId, $image->id, $image->toolkits)) {
                $this->chooseImage($image, $agents->actorOf($agentActorId));
            }
        }

        $image->answerProgram();
    }

    /**
     * What the failed build printed; a plain sentence when it says nothing.
     */
    private function failureOf(ToolkitImage $image): string
    {
        return $image->failedBuild()
            ->map(static fn (ToolkitBuild $build): string => $build->problemText())
            ->filter(filled(...))
            ->getOrElse(__('toolkits.programs.failed'));
    }
}
