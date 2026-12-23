<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginSourceType;

/**
 * Where a release was staged from: the shipped package's key, the imported folder's name, or the repository with its
 * tag or branch and the exact commit.
 */
final class ReleaseSourceData extends JournalData
{
    /**
     * @param  PluginSourceType  $type
     * @param  string  $location
     * @param  Option<string>  $revision
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly PluginSourceType $type,
        public readonly string $location,
        public readonly Option $revision,
        public readonly Option $commit,
    ) {}
}
