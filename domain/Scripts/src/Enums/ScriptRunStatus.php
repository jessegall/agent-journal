<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

/**
 * Where a profile script run stands: running its instructions, suspended on a step the host still owes, admitted to
 * the final checks, returned to the actor with what to do, or held for repair.
 *
 * @deprecated
 */
enum ScriptRunStatus: string
{
    case Running = 'running';
    case Suspended = 'suspended';
    case FinalVerifications = 'final_checks';
    case Returned = 'returned';
    case Held = 'held';

    /**
     * Whether the run still has instructions to go through.
     */
    public function isUnfinished(): bool
    {
        return $this === self::Running || $this === self::Suspended;
    }

    /**
     * @return list<self>
     */
    public static function unfinished(): array
    {
        $unfinished = array_filter(self::cases(), fn (self $status) => $status->isUnfinished());

        return array_values($unfinished);
    }
}
