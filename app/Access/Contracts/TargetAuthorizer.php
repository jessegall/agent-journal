<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;

/**
 * Authorization of another actor than the caller, such as the agent a message asks to answer: the target's own
 * provider decides from its own stored source, and the caller's rights never count.
 */
interface TargetAuthorizer
{
    /**
     * Whether the target actor may have this access to the subject.
     */
    public function isAuthorized(ActorReference $target, object $subject, AccessType $access): bool;

    /** @param class-string $model */
    public function isAuthorizedForModel(ActorReference $target, string $model, AccessType $access): bool;

    /**
     * Refuses a target actor whose authority the journal does not hold.
     */
    public function assertStoredAuthority(ActorReference $target): void;

    /**
     * @param  class-string<Policy>  $policy
     * @param  object|class-string  $subject
     *
     * @throws ActorNotAllowed
     */
    public function authorize(ActorReference $target, string $policy, object|string $subject, AccessType $access): void;

    /**
     * @param  class-string<Policy>  $policy
     * @param  object|class-string  $subject
     * @param  list<AccessType>  $accesses
     * @return list<AccessType>
     */
    public function filterActions(
        ActorReference $target,
        string $policy,
        object|string $subject,
        array $accesses,
    ): array;
}
