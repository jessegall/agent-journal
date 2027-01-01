<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a guest asks the journal to do.
 */
enum GuestRequestType: string
{
    use ComparesSelf;

    case Join = 'join';

    case Leave = 'leave';

    case Presence = 'presence';
}
