<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders of a project a plugin checks and leaves out, the largest first.
 */
#[TypeScript]
final class PluginFoldersData extends JournalData
{
    /**
     * @param  Option<int>  $filesCount  how many files are left to check; none before the plugin read the project
     * @param  bool  $isLooking  whether the plugin looks for the folders now
     * @param  list<PluginFolderData>  $checked
     * @param  list<PluginFolderData>  $leftOut
     */
    public function __construct(
        public readonly Option $filesCount,
        public readonly bool $isLooking,
        #[DataCollectionOf(PluginFolderData::class)]
        public readonly array $checked,
        #[DataCollectionOf(PluginFolderData::class)]
        public readonly array $leftOut,
    ) {}
}
