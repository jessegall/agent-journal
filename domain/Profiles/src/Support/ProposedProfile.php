<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Access\Dtos\RefusedGrant;
use App\Agents\Enums\ExecutionModeType;
use App\Agents\Enums\ModelTier;
use App\Drivers\DriverKey;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\StopCondition;
use App\Sessions\Support\StartProfileKey;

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
        public StartProfileKey $key,
        public string $label,
        public ProfileBase $base,
        public string $instructions,
        public ModelTier $tier,
        public DriverKey|null $preferredDriver,
        public ExecutionModeType|null $container,
        public PolicyOverride $override,
        public array $stopConditions,
        public array $refusedGrants = [],
        public array $refusedCommands = [],
        public string $description = '',
        public bool|null $canDispatchSubagents = null,
        public bool $canDispatchNativeSubagents = false,
    ) {}
}
