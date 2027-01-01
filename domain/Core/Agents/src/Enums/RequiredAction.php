<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a required goal asks the agent to do with a message.
 */
enum RequiredAction: string
{
    use ComparesSelf;

    case Answer = 'answer';

    case Report = 'report';

    case Read = 'read';

    case ReadAndAnswer = 'read_and_answer';
}
