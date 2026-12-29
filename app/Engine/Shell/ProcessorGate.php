<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Enums\ProcessorState;

/**
 * Holds back the next long command of one line while one runs and the processor is full.
 */
final class ProcessorGate
{
    /**
     * What Health says of the processor, once it was asked.
     *
     * @var Option<ProcessorState>
     */
    private Option $state;

    public function __construct(private int $longRunning)
    {
        $this->state = new None();
    }

    /**
     * Whether a long command of the line runs and the processor is full.
     */
    public function isShut(): bool
    {
        return $this->longRunning > 0 && $this->state()->is(ProcessorState::Full);
    }

    /**
     * Counts a long command that starts now.
     */
    public function recordLongStart(): void
    {
        $this->longRunning++;
    }

    /**
     * What Health says of the processor, asked once.
     */
    private function state(): ProcessorState
    {
        if ($this->state->isEmpty()) {
            $isOpen = HealthAlert::isOpen(HealthMeasure::Processor);
            $state = $isOpen ? ProcessorState::Full : ProcessorState::Free;

            $this->state = new Some($state);
        }

        return $this->state->get();
    }
}
