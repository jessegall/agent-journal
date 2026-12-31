<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who wrote a message.
 */
enum MessageSender: string
{
    use ComparesSelf;

    case User = 'user';
    case Agent = 'agent';
    case Journal = 'journal';
    case Outside = 'outside';
}
