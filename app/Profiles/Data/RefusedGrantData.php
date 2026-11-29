<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Profiles\Values\RefusedGrant;
use Spatie\LaravelData\Data;

/**
 * One refused grant as a proposal writes it: the policy class and the access.
 */
final class RefusedGrantData extends Data
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function __construct(
        public readonly string $policy,
        public readonly AccessType $access,
    ) {}

    public function toRefusedGrant(): RefusedGrant
    {
        return new RefusedGrant($this->policy, $this->access);
    }
}
