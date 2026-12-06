<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Agents\Enums\AccessType;

/**
 * Where an area names the policies the journal itself may act on through one of its trusted entries.
 */
interface SystemEntryPolicyRegistry
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $entry, string $policy): void;

    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function allowAccesses(string $entry, string $policy, array $accesses): void;
}
