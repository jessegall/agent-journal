<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

/**
 * The types of waits that name no record; their subject is the wait itself.
 */
final class TaskWaitTypes
{
    public const string TIME = 'time';

    public const string CHECK = 'check';

    /**
     * A check an agent asked for; its subject is what the user approves.
     */
    public const string APPROVED_CHECK = 'approved_check';
}
