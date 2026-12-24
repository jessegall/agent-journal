<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why an invite opens nothing any more, in the words the other journal gets.
 */
enum InviteRefusal: string
{
    use ComparesSelf;

    case Used = 'used';
    case Cancelled = 'withdrawn';
    case Expired = 'expired';
}
