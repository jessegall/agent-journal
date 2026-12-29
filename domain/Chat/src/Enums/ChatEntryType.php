<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an entry of a chat is: a message of its inbox, a chat mark, a change of its agent, the card of a record, a
 * record as its own domain draws it, what its agent writes with another agent or a child agent, or one message to
 * several of them.
 */
enum ChatEntryType: string
{
    use ComparesSelf;

    case Message = 'message';
    case Mark = 'mark';
    case AgentChange = 'agent-change';
    case Card = 'card';
    case Moment = 'moment';
    case AgentMessage = 'agent-message';
    case WorkMessage = 'work-message';
    case BulkMessage = 'bulk-message';
}
