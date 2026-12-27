<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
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
     * @param  Option<PageActionData>  $search  has the plugin look for them anew; none for a plugin that cannot, while it is off, and for a viewer who does not own the journal
     * @param  Option<string>  $failure  why the last search ended without them
     */
    public function __construct(
        public readonly Option $filesCount,
        public readonly bool $isLooking,
        #[DataCollectionOf(PluginFolderData::class)]
        public readonly array $checked,
        #[DataCollectionOf(PluginFolderData::class)]
        public readonly array $leftOut,
        public readonly Option $search,
        public readonly Option $failure,
    ) {}
}
