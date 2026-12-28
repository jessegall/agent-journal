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
        $request = __($prompt, self::factsOf($event));
        $choices = __('agents.prompts.process_check.choices', ['minutes' => $event->stopsAfterMinutes]);

        return "{$request}\n{$choices}";
    }

    /**
     * The same facts for the agent that started the one the command belongs to.
     *
     * @param  ProcessReviewRequested  $event
     * @param  string  $agent  the name of the agent whose command it is
     * @return string
     */
    public static function promptToParentOf(ProcessReviewRequested $event, string $agent): string
    {
        return __('agents.prompts.process_check.of_child', [
            ...self::factsOf($event),
            'agent' => $agent,
        ]);
    }

    /**
     * What the command does now, as the prompts name it.
     *
     * @param  ProcessReviewRequested  $event
     * @return array<string, int|string>
     */
    private static function factsOf(ProcessReviewRequested $event): array
    {
        return [
            'name' => $event->name,
            'process' => $event->number->getOrElse($event->processId),
            'minutes' => $event->activity->minutesRunning,
            'output' => ProcessActivityPrompt::outputPromptOf($event->activity),
            'processor' => ProcessActivityPrompt::processorPromptOf($event->activity->processorUse),
        ];
    }
}
