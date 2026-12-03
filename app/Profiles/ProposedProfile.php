<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Agents\Enums\ExecutionModeType;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Dtos\RefusedGrant;
use App\Profiles\Enums\InstancePolicy;
use App\Profiles\Enums\ModelTier;
use App\Scripts\Data\StopCondition;

/**
 * One profile as a proposal describes it, before its policy is resolved: its key, label, type, instructions, model
 * rules, skill lists, where it asks to run, its override of the inherited policy, its own stop conditions and the
 * abilities of its base it withholds.
 */
final readonly class ProposedProfile
{
    /**
     * @param  list<StopCondition>  $stopConditions
     * @param  list<RefusedGrant>  $refusedGrants
     * @param  list<string>  $refusedCommands  application command classes the profile refuses outright
     */
    public function __construct(
        public ProfileKey $key,
        public string $label,
        public ProfileBase $base,
        public string $instructions,
        public ModelTier $tier,
        public string|null $preferredDriver,
        public ExecutionModeType|null $container,
        public PolicyOverride $override,
        public array $stopConditions,
        public array $refusedGrants = [],
        public array $refusedCommands = [],
        public InstancePolicy $instances = InstancePolicy::Reusable,
        public string $description = '',
        public DelegationPolicy $delegation = new DelegationPolicy(),
    ) {}
}
