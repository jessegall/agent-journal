<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Enums;

/**
 * What a line a kept provider wrote means to the journal.
 *
 * @deprecated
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
}
