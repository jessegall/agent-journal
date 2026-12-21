<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an entry of a chat is: a message of its inbox, a chat mark, the card of a record, a record as its own domain draws it, or the box of what its
 * agent and another agent write to each other.
 */
enum ChatEntryType: string
{
    use ComparesSelf;
    case Message = 'message';
    case Mark = 'mark';
    case Card = 'card';
    case Moment = 'moment';
    case AgentMessage = 'agent-message';
    case SubagentMessage = 'subagent-message';
}
