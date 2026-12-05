<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;

/**
 * The policies an inbox member may be granted at all, each registered by the domain that owns it: reading, posting,
 * pinning, adding records to and changing members of the inboxes it is in. Every other policy refuses an inbox member.
 */
final class InboxMemberPolicyRegistry implements InboxMemberPolicyRegistryContract
{
    /**
     * @var array<class-string<Policy>, list<AccessType>|null>
     */
    private array $policies = [];

    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $policy): void
    {
        $this->policies[$policy] = null;
    }

    public function allowAccesses(string $policy, array $accesses): void
    {
        $this->policies[$policy] = $accesses;
    }

    public function allows(string $policy, AccessType $access): bool
    {
        if (! array_key_exists($policy, $this->policies)) {
            return false;
        }

        $accesses = $this->policies[$policy];

        return $accesses === null || in_array($access, $accesses, true);
    }
}
