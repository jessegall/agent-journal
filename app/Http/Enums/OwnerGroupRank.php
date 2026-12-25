<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a group of records stands among the others: what nobody has first, then what users have, then the chats, the one
 * with the newest record first, what stands in no chat, and last what is shared with the agent of the chosen chat.
 */
enum OwnerGroupRank: int
{
    use ComparesSelf;
    case Unassigned = 0;
    case Users = 1;
    case Chat = 2;
    case WithoutChat = 3;
    case Shared = 4;
}
