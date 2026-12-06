<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * The second group member event without a shared group.
 */
final readonly class GroupMemberRemoved implements MembershipEvent
{
    use DefersUntilCommit;

    public function __construct(public string $memberId) {}
}
