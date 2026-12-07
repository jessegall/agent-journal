<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Agents\Enums\AccessType;

/**
 * Where an area names the policies each entry may be granted: a trusted entry of the journal itself, or inbox members.
 */
interface GrantRegistry
{
    public const string INBOX_MEMBER = 'inbox member';

    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $entry, string $policy): void;

    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function allowAccesses(string $entry, string $policy, array $accesses): void;

    /**
     * Whether the entry is granted the access on the policy.
     *
     * @param  class-string<Policy>  $policy
     */
    public function includes(string $entry, string $policy, AccessType $access): bool;
}
