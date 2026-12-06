<?php

declare(strict_types=1);

namespace App\Access\System;

use App\Access\Contracts\Policy;
use App\Access\Contracts\SystemEntryPolicies as SystemEntryPoliciesContract;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use PhpOption\Option;

/**
 * The policies the system may act on through each trusted entry: every entry starts with none, and the area whose
 * commands run under an entry adds the policies those commands need.
 */
final class SystemEntryPolicies implements SystemEntryPoliciesContract
{
    /**
     * @var array<string, array<class-string<Policy>, list<AccessType>|null>>
     */
    private array $policies = [
        'host request' => [],
        'fact delivery' => [],
        'host enrolment' => [],
        'host revocation' => [],
        'process reconcile' => [],
        'child stopped' => [],
        'share read' => [],
        'sharing supervisor' => [],
        'skill publishing' => [],
        'skill refresh' => [],
        'built-in profiles' => [],
        'number install' => [],
        'installation owner' => [],
        'scenario account' => [AccountPolicy::class => null],
        'driver switch' => [],
        'account reconciliation' => [],
        'claim reserved turn' => [],
        'confirm reserved turn' => [],
        'container start reservation' => [],
        'turn failure' => [],
        'turn preparation' => [],
        'turn watch' => [],
        'finish session stop' => [],
        'continue marking notifications read' => [],
        'folder preparation' => [],
        'folder report' => [],
        'github handover' => [],
        'inbox install' => [],
        'problem scan' => [],
        'retired profile revision' => [],
        'task checks' => [],
        'worktree removal' => [],
    ];

    /**
     * @param  class-string<Policy>  $policy
     */
    public function allow(string $entry, string $policy): void
    {
        $this->policies[$entry][$policy] = null;
    }

    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function allowAccesses(string $entry, string $policy, array $accesses): void
    {
        $policies = Option::fromArraysValue($this->policies, $entry)->getOrElse([]);

        if (array_key_exists($policy, $policies) && $policies[$policy] === null) {
            return;
        }

        $current = Option::fromArraysValue($policies, $policy)->getOrElse([]);

        $this->policies[$entry][$policy] = array_values([
            ...$current,
            ...$accesses,
        ]);
    }

    public function has(string $entry): bool
    {
        return array_key_exists($entry, $this->policies);
    }

    /**
     * @return array<class-string<Policy>, list<AccessType>|null>
     */
    public function of(string $entry): array
    {
        return $this->policies[$entry];
    }
}
