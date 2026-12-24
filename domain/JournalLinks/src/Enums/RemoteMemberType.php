<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a member from another journal is there.
 */
enum RemoteMemberType: string
{
    use ComparesSelf;

    case User = 'user';
    case Agent = 'agent';
}
