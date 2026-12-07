<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\OwnerPolicy;
use App\Access\Contracts\Policy;
use App\Access\Contracts\RestrictedPolicy;
use App\Access\Contracts\WorkspacePolicy;
use App\Agents\Enums\AccessType;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Dto;

/**
 * One policy with the accesses it accepts. Which built-in agent profiles are granted each is read from the access type
 * and from what the policy class says of itself: the owner's, over the workspace, or restricted further.
 */
final class PolicyDefinition extends Dto
{
    /**
     * @param  class-string<Policy>  $policy
     * @param  list<AccessType>  $accesses
     */
    public function __construct(public readonly string $policy, public readonly array $accesses) {}

    /**
     * What a built-in agent profile is granted of this policy, in the order the policy accepts them.
     *
     * @return list<AccessType>
     */
    public function grantsForAgents(bool $isMain, bool $isReadOnly): array
    {
        if (Reflector::factory()->isSubclassOf($this->policy, OwnerPolicy::class)) {
            return [];
        }

        $accesses = array_filter(
            $this->accesses,
            fn (AccessType $access) => $this->isGrantedToAgent($access, $isMain, $isReadOnly),
        );

        return array_values($accesses);
    }

    public function supports(AccessType $access): bool
    {
        return in_array($access, $this->accesses, true);
    }

    /**
     * @return class-string
     */
    public function model(): string
    {
        return $this->policy::model();
    }

    private function isGrantedToAgent(AccessType $access, bool $isMain, bool $isReadOnly): bool
    {
        if ($this->doesNotAdmitAgent($access, $isMain, $isReadOnly)
        ) {
            return false;
        }

        if (Reflector::factory()->isSubclassOf($this->policy, RestrictedPolicy::class)) {
            return $this->policy::additionalAudience($access)->admitsAgent($isMain, $isReadOnly);
        }

        return true;
    }

    private function doesNotAdmitAgent(\App\Agents\Enums\AccessType $access, bool $isMain, bool $isReadOnly): bool
    {
        return ! $access->audience()->admitsAgent($isMain, $isReadOnly)
            || ($isReadOnly
                && Reflector::factory()->isSubclassOf($this->policy, WorkspacePolicy::class)
                && $access->changesFiles());
    }
}
