<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

/**
 * What happens next with an agent that waits.
 */
enum WaitNext: string
{
    /**
     * It starts once what it waits for is free.
     */
    case StartsByItself = 'starts_by_itself';

    /**
     * It tries again within seconds, and then goes on with another model or account.
     */
    case TriesAgain = 'tries_again';

    /**
     * It tries all it may use again each half minute.
     */
    case TriesEachHalfMinute = 'tries_each_half_minute';

    /**
     * The request was taken, so only its answer is waited for.
     */
    case KeepsWaiting = 'keeps_waiting';
}
