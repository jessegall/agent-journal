<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Events\ProcessReviewRequested;

/**
 * Writes the request to an agent to review a running background command, with what that command does now.
 */
final readonly class ProcessReviewPrompt
{
    /**
     * The request, and on the next line what the agent can do.
     */
    public static function promptOf(ProcessReviewRequested $event): string
    {
        $prompt = $event->isOfNative ? 'agents.prompts.process_check.started_agent' : 'agents.prompts.process_check';

        $request = __($prompt, [
            'name' => $event->name,
            'process' => $event->number->getOrElse($event->processId),
            'minutes' => $event->activity->minutesRunning,
            'output' => ProcessActivityPrompt::outputPromptOf($event->activity),
            'processor' => ProcessActivityPrompt::processorPromptOf($event->activity->processorUse),
        ]);

        $choices = __('agents.prompts.process_check.choices', ['minutes' => $event->stopsAfterMinutes]);

        return "{$request}\n{$choices}";
    }
}
