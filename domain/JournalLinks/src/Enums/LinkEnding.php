<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a chat is shared with the other journal no longer.
 */
enum LinkEnding: string
{
    use ComparesSelf;

    /**
     * Someone here left, or deleted the chat.
     */
    case Here = 'here';

    /**
     * Someone of the other journal left, or deleted the chat.
     */
    case There = 'there';

    /**
     * Nothing came from it for too long.
     */
    case Quiet = 'quiet';

    /**
     * This journal went to another address, which the other one does not know.
     */
    case Moved = 'moved';
}
