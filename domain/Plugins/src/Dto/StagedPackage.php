<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Support\PluginPackage;

/**
 * A checked package with the source it came from, a repository's always with the exact commit that was fetched.
 */
final readonly class StagedPackage
{
    public function __construct(public PluginPackage $package, public StagePluginReleaseData $source) {}
}
