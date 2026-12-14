<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an entry of a chat is: a message of its inbox, a chat mark or the card of a record.
 */
enum ChatEntryType: string
{
    use ComparesSelf;
    case Message = 'message';
    case Mark = 'mark';
    case Card = 'card';
}
