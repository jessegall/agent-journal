<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

/**
 * The types of waits that name no record.
 */
final class TaskWaitTypes
{
    public const string TIME = 'time';

    public const string CHECK = 'check';

    /**
     * A check an agent asked for; its subject is what the user approves.
     */
    public const string APPROVED_CHECK = 'approved_check';

    /**
     * A block only a user opens, which has no kept wait.
     */
    public const string USER = 'user';
}
