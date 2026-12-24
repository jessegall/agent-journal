<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why an invite opens nothing any more, in the words the other journal is told.
 */
enum InviteRefusal: string
{
    use ComparesSelf;

    case Used = 'used';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';
}
