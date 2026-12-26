<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why nobody needs the folder of a chat any more.
 */
enum FinishedChatType: string
{
    use ComparesSelf;
    case CleanedUpAgent = 'cleaned-up-subagent';
    case DeletedAgent = 'deleted-agent';
    case DeletedChat = 'deleted-chat';
}
