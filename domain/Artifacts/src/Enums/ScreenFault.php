<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why the journal has no file for a screen, beside the reasons the writer itself gives.
 */
enum ScreenFault: string
{
    use ComparesSelf;

    case TookTooLong = 'took_too_long';
    case NotChecked = 'not_checked';
    case Stopped = 'stopped';
    case KeptFailing = 'kept_failing';
    case NotMade = 'not_made';
}
