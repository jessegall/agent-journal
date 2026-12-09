<?php

declare(strict_types=1);

namespace App\Drivers\Enums;

/**
 * What a line a kept provider wrote means to the journal.
 */
enum DriverFrameType: string
{
    case Ready = 'ready';
    case PromptAccepted = 'prompt accepted';
    case Completed = 'completed';
    case Failed = 'failed';
    case Thinking = 'thinking';

    /**
     * Whether the frame ends the turn that runs.
     */
    public function endsTurn(): bool
    {
        return $this === self::Completed || $this === self::Failed;
    }

    /**
     * Whether the frame ends the turn cleanly.
     */
    public function isCompletion(): bool
    {
        return $this === self::Completed;
    }
}
