<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Dto\ProcessSigns;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Events\ProcessAskedAbout;

/**
 * The words that ask an agent to check on a command it has running in the background, with what the journal sees of it.
 */
final readonly class ProcessQuestion
{
    /**
     * The question, then what the agent can do.
     */
    public static function textOf(ProcessAskedAbout $asked): string
    {
        $question = __('agents.prompts.process_check', [
            'name' => $asked->name,
            'process' => $asked->processId,
            'minutes' => $asked->signs->minutesRunning,
            'output' => self::outputOf($asked->signs),
            'processor' => self::processorOf($asked->signs->processorUse),
        ]);

        $choices = $asked->stopsAfterMinutes
            ->map(static fn (int $minutes): string => __('agents.prompts.process_check.moved', ['minutes' => $minutes]))
            ->getOrElse(__('agents.prompts.process_check.started'));

        return "{$question}\n{$choices}";
    }

    /**
     * When the command last printed something.
     */
    private static function outputOf(ProcessSigns $signs): string
    {
        if (! $signs->isOutputKnown) {
            return __('agents.prompts.process_check.unknown');
        }

        return $signs->minutesSilent
            ->map(static fn (int $minutes): string => __('agents.prompts.process_check.minutes_ago', [
                'minutes' => $minutes,
            ]))
            ->getOrElse(__('agents.prompts.process_check.nothing'));
    }

    /**
     * Whether the programs of the command use the processor.
     */
    private static function processorOf(ProcessorUse $use): string
    {
        return match ($use) {
            ProcessorUse::Working => __('agents.prompts.process_check.working'),
            ProcessorUse::Idle => __('agents.prompts.process_check.idle'),
            ProcessorUse::Unknown => __('agents.prompts.process_check.unknown'),
        };
    }
}
