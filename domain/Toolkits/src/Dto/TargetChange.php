<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use PhpOption\Option;

/**
 * What reconciling a profile's selection with its profile and its target changes: the selection retires when the
 * profile is gone; otherwise it builds for the profile's driver, with a new build when its target is known and none
 * exists, or an observation of the target first when it is not known yet.
 */
final class TargetChange extends JournalDto
{
    /**
     * @param  bool  $isProfileGone
     * @param  Option<string>  $provider  the key of the profile's driver
     * @param  Option<BuildRequest>  $request
     * @param  Option<ObserveToolkitTarget>  $observation
     */
    public function __construct(
        public readonly bool $isProfileGone,
        public readonly Option $provider,
        public readonly Option $request,
        public readonly Option $observation,
    ) {}
}
