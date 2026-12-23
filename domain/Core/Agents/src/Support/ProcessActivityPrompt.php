<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Enums\ProcessorUse;

/**
 * Writes for an agent what a running process does.
 */
final readonly class ProcessActivityPrompt
{
    /**
     * When the command last printed something.
     */
    public static function outputPromptOf(ProcessActivityData $activity): string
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
    public static function processorPromptOf(ProcessorUse $use): string
    {
        return match ($use) {
            ProcessorUse::Working => __('agents.prompts.process_check.working'),
            ProcessorUse::Idle => __('agents.prompts.process_check.idle'),
            ProcessorUse::Unknown => __('agents.prompts.process_check.unknown'),
        };
    }
}
