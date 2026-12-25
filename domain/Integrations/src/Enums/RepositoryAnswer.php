<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the user of an account said to a repository somebody wants to reach with it.
 */
enum RepositoryAnswer: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case ThisChat = 'this_chat';
    case EveryChat = 'every_chat';
    case Denied = 'denied';
}
