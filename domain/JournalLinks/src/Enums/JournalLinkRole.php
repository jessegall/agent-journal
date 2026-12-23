<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which side of a shared chat this journal is: the host made the invite, the guest joined with it.
 */
enum JournalLinkRole: string
{
    use ComparesSelf;

    case Host = 'host';
    case Guest = 'guest';
}
