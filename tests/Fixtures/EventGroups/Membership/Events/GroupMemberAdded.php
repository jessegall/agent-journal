<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\Membership\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An group member event that shares its stem with another and no group, and carries the member id its group leaves out.
 */
final readonly class GroupMemberAdded implements MembershipEvent
{
    use DefersUntilCommit;

    public function __construct(public string $memberId) {}
}
