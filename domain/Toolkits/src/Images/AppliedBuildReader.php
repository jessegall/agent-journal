<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;

/**
 * Reads the builds of the choice a selection applied.
 */
final readonly class AppliedBuildReader
{
    /**
     * The newest build of the selection's applied choice, on any target; none before one is made.
     *
     * @param  Option<ToolkitSelection>  $selection
     * @return Option<ToolkitBuild>
     */
    public function newestOf(Option $selection = new None()): Option
    {
        return $selection
            ->flatMap(static fn (ToolkitSelection $found): Option => $found->applied_digest)
            ->flatMap(self::newestBuildOf(...));
    }

    /**
     * The newest build of the toolkits with the digest.
     *
     * @return Option<ToolkitBuild>
     */
    private static function newestBuildOf(string $digest): Option
    {
        return ToolkitBuild::query()->forSelection($digest)->newestFirst()->option();
    }
}
