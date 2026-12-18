<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\BuildTargetData;

/**
 * What a profile's selection is reconciled with: the driver the profile runs on now, that driver's target as it was
 * captured once, and whether the applied choice has its build for that target already.
 */
final class ProfileTarget extends JournalDto
{
    /**
     * @param  Option<string>  $provider  the key of the profile's driver; none when the profile is gone
     * @param  Option<BuildTargetData>  $target  the driver's target; none while it is not known
     * @param  bool  $isBuilt
     */
    public function __construct(
        public readonly Option $provider,
        public readonly Option $target,
        public readonly bool $isBuilt,
    ) {}
}
