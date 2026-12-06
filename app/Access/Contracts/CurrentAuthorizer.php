<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Enums\AccessType;

/**
 * Authorization for whoever acts in this request, through the authorizer of its type's provider.
 */
interface CurrentAuthorizer
{
    /**
     * Whether whoever acts in this request may have this access to the subject.
     */
    public function isAuthorized(object $subject, AccessType $access): bool;

    /** @param class-string $model */
    public function isAuthorizedForModel(string $model, AccessType $access): bool;

    /**
     * @param  class-string<Policy>  $policy
     * @param  object|class-string  $subject
     *
     * @throws ActorNotAllowed
     */
    public function authorize(string $policy, object|string $subject, AccessType $access): void;

    /**
     * The accesses of the list the acting actor may have on the subject, in the order given.
     *
     * @param  class-string<Policy>  $policy
     * @param  object|class-string  $subject
     * @param  list<AccessType>  $accesses
     * @return list<AccessType>
     */
    public function filterActions(string $policy, object|string $subject, array $accesses): array;
}
