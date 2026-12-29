<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * How far a command is with the step it is on, as it printed that itself. A build that starts again at 0% is on its next
 * step.
 */
final class ProcessProgress extends JournalDto
{
    /**
     * @param  int  $percentage
     * @param  int  $step  1 for the first step, also for a command that has only one
     */
    public function __construct(public readonly int $percentage, public readonly int $step) {}

    /**
     * Whether the step is not done yet.
     */
    public function isUnfinished(): bool
    {
        return $this->percentage < 100;
    }

    /**
     * How far it is, as an agent reads it.
     */
    public function text(): string
    {
        if ($this->step === 1) {
            return "{$this->percentage}%";
        }

        return __('core.engine.shell.dto.process_progress.text', [
            'percentage' => $this->percentage,
            'step' => $this->step,
        ]);
    }
}
