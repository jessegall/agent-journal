<?php

declare(strict_types=1);

namespace App\Engine\Records\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why the public link of a shared record ended.
 */
enum SharedLinkEndReason: string
{
    use ComparesSelf;

    case Ended = 'ended';
    case Expired = 'expired';
    case RecordGone = 'record_gone';
    case AccountGone = 'account_gone';
    case Updated = 'updated';
    case AddressLeft = 'address_left';
    case SwitchedOff = 'switched_off';
}
