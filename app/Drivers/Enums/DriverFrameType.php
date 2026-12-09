<?php

declare(strict_types=1);

namespace App\Drivers\Enums;

use App\Sessions\Enums\TurnEnd;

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
     * How a frame that ends the turn ended it: completed, or failed after the provider took the prompt.
     */
    public function turnEnd(): TurnEnd
    {
        if ($this === self::Completed) {
            return TurnEnd::Completed;
        }

        return TurnEnd::Failed;
    }
}
