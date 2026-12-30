<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the question stands that a chat requested in the terminal: whether it takes newer files by itself.
 */
enum UpdateQuestion: string
{
    use ComparesSelf;

    case NotAsked = 'not_asked';
    case Asked = 'asked';
    case Sent = 'sent';
    case Shown = 'shown';
}
