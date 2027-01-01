<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a request of a guest stands, as the guest program reads it.
 */
enum GuestRequestState: string
{
    use ComparesSelf;

    case Waiting = 'waiting';

    case Joined = 'joined';

    case Refused = 'refused';

    case Done = 'done';
}
