<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What can change in a shared chat, as the two journals call it.
 */
enum LinkChangeKind: string
{
    use ComparesSelf;

    case Written = 'message.written';

    case Deleted = 'message.deleted';

    /**
     * Someone left: nothing comes after it.
     */
    case Ended = 'link.ended';
}
