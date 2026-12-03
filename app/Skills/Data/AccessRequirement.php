<?php

declare(strict_types=1);

namespace App\Skills\Data;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use Spatie\LaravelData\Dto;

/**
 * One grant a skill or a guidance line needs: an access on a policy, decided on the policy's model class.
 */
final class AccessRequirement extends Dto
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function __construct(public readonly string $policy, public readonly AccessType $access) {}

    /**
     * The requirement as written in a stored condition: the policy class and the access.
     */
    public function key(): string
    {
        return $this->policy.':'.$this->access->value;
    }

    /**
     * Whether the calling actor's own profile grants the access; a failing policy throws, never answers no.
     */
    public function isGrantedToCaller(CurrentAuthorizer $authorizer): bool
    {
        return $authorizer->filterActions($this->policy, $this->policy::model(), [$this->access]) !== [];
    }
}
