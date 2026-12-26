<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One folder in a list of the plugin's page of a project, with how many files it gives or takes away.
 */
#[TypeScript]
final class PluginFolderData extends JournalData
{
    /**
     * @param  string  $pattern  relative to the project
     * @param  Option<int>  $count  none when it holds no file, and before the plugin read the project
     * @param  bool  $isGone  whether a checked folder holds no file any more
     */
    public function __construct(
        public readonly string $pattern,
        public readonly Option $count,
        public readonly bool $isGone,
    ) {}
}
