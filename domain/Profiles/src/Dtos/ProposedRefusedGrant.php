<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Access\Contracts\Policy;
use App\Access\Dtos\RefusedGrant;
use App\Agents\Enums\AccessType;
use App\Data\Casts\PolicyNameCast;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * One refused grant as a proposal writes it: the policy class and the access.
 */
final class ProposedRefusedGrant extends Dto
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function __construct(
        #[WithCast(PolicyNameCast::class)]
        public readonly string $policy,
        public readonly AccessType $access,
    ) {}

    public function toRefusedGrant(): RefusedGrant
    {
        return new RefusedGrant($this->policy, $this->access);
    }
}
