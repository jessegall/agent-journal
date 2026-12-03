<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Enums\InstancePolicy;
use App\Profiles\Exceptions\ProfileProposalRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The fields of one proposed profile as the proposal writes them, besides its policy override; a label left out is
 * the profile's key.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProposedProfileFields extends Dto
{
    /**
     * @param  list<ProposedStopCondition>  $stopConditions
     * @param  list<ProposedRefusedGrant>  $refusedGrants  grants of its base this profile does not hold
     * @param  list<string>  $refusedCommands  application command classes the profile refuses outright
     */
    public function __construct(
        public readonly string $base,
        // The tier of work that names the default model; without one the base type's tier.
        public readonly int|null $tier = null,
        public readonly string|null $label = null,
        public readonly string $description = '',
        public readonly string $instructions = '',
        public readonly string|null $preferredDriver = null,
        public readonly string|null $container = null,
        #[DataCollectionOf(ProposedStopCondition::class)]
        public readonly array $stopConditions = [],
        #[DataCollectionOf(ProposedRefusedGrant::class)]
        public readonly array $refusedGrants = [],
        public readonly array $refusedCommands = [],
        public readonly string $instances = 'reusable',
        // The profiles this one may delegate a job to and its tree's limits; without it, it delegates nothing.
        public readonly DelegationPolicy $delegation = new DelegationPolicy(),
    ) {}

    /**
     * How many subagents the profile may have; a value it does not know refuses the proposal.
     *
     * @throws ProfileProposalRefused
     */
    public function instancePolicy(string $key): InstancePolicy
    {
        $policy = InstancePolicy::tryFrom($this->instances);

        return $policy ?? throw ProfileProposalRefused::unknownInstances($key, $this->instances);
    }
}
