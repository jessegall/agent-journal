<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What a state label shows before its word: a spinner while the work goes on, a check once it is done, an alert when
 * it failed.
 *
 * @deprecated
 */
enum StateMark: string
{
    case Busy = 'busy';
    case Done = 'done';
    case Failed = 'failed';
}
