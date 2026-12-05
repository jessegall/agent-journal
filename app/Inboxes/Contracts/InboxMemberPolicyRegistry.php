<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;

/**
 * The policies an inbox member may be granted at all, each named by the domain that owns it; every other policy
 * refuses an inbox member.
 */
interface InboxMemberPolicyRegistry
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $policy): void;

    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function allowAccesses(string $policy, array $accesses): void;

    /**
     * Whether the inbox member policy of that name is switched on.
     */
    public function allows(string $policy, AccessType $access): bool;
}
