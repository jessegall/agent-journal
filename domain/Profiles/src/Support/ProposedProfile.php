<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Agents\Enums\ExecutionModeType;
use App\Agents\Enums\ModelTier;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Data\StopCondition;
use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * One profile as a proposal describes it, before its policy is resolved: its key, label, instructions, model
 * rules, skill lists, where it asks to run, its override of the inherited policy, and its own stop
 * conditions.
 *
 * @deprecated
 */
final readonly class ProposedProfile
{
    /**
     * @param  list<StopCondition>  $stopConditions
     */
    public function __construct(
        public StartProfileKey $key,
        public string $label,
        public string $instructions,
        public ModelTier $tier,
        public DriverKey|null $preferredDriver,
        public ExecutionModeType|null $container,
        public PolicyOverride $override,
        public array $stopConditions,
        public string $description = '',
        public bool|null $canDispatchSubagents = null,
        public bool $canDispatchNativeSubagents = false,
    ) {}
}
