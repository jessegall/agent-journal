<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Enums\ProcessorUse;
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
        $request = __('agents.prompts.process_check', [
            'name' => $event->name,
            'process' => $event->processId,
            'minutes' => $event->activity->minutesRunning,
            'output' => self::outputPromptOf($event->activity),
            'processor' => self::processorPromptOf($event->activity->processorUse),
        ]);

        $choices = __('agents.prompts.process_check.choices', ['minutes' => $event->stopsAfterMinutes]);

        return "{$request}\n{$choices}";
    }

    /**
     * When the command last printed something.
     */
    private static function outputPromptOf(ProcessActivityData $activity): string
    {
        if (! $activity->isOutputKnown) {
            return __('agents.prompts.process_check.unknown');
        }

        return $activity->minutesSilent
            ->map(self::silencePromptOf(...))
            ->getOrElse(__('agents.prompts.process_check.nothing'));
    }

    /**
     * How long ago the command printed something.
     */
    private static function silencePromptOf(int $minutes): string
    {
        return __('agents.prompts.process_check.minutes_ago', ['minutes' => $minutes]);
    }

    /**
     * Whether the command uses the processor.
     */
    private static function processorPromptOf(ProcessorUse $use): string
    {
        return match ($use) {
            ProcessorUse::Working => __('agents.prompts.process_check.working'),
            ProcessorUse::Idle => __('agents.prompts.process_check.idle'),
            ProcessorUse::Unknown => __('agents.prompts.process_check.unknown'),
        };
    }
}
