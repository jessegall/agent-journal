<?php

declare(strict_types=1);

namespace App\Engine\Recordings\Enums;

/**
 * What a line of a recording holds.
 */
enum RecordedType: string
{
    case Command = 'command';
    case Event = 'event';

    /**
     * The failure a command or event ended with.
     */
    case Refusal = 'refusal';

    /**
     * A command that met another one and was done again, with the lines of the tries that were rolled back.
     */
    case DoneAgain = 'done_again';

    /**
     * The end of the recording, with the steps whose chain was cut off.
     */
    case End = 'end';

    /**
     * How far a chain is, which stands in no file.
     */
    case StepEnded = 'step_ended';
    case JobQueued = 'job_queued';
    case JobEnded = 'job_ended';

    /**
     * Whether it only says how far a chain is.
     */
    public function isProgress(): bool
    {
        return in_array($this, [self::StepEnded, self::JobQueued, self::JobEnded], true);
    }
}
