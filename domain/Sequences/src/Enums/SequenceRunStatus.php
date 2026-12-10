<?php

declare(strict_types=1);

namespace Domain\Sequences\Enums;

/**
 * Where one run of a sequence stands, as the stack sees it.
 *
 * @deprecated
 */
enum SequenceRunStatus: string
{
    case Running = 'running';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function needsWork(): bool
    {
        return $this === self::Running;
    }
}
