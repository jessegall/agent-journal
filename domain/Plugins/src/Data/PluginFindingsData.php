<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPagePagerData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a check found, a page at a time: how many findings there are by rule and by folder, each a link that narrows the
 * list to them, and one page of the findings by file.
 */
#[TypeScript]
final class PluginFindingsData extends JournalData
{
    /**
     * @param  int  $total  all findings of the check
     * @param  int  $listed  those the list is narrowed to
     * @param  list<PluginFindingCountData>  $rules
     * @param  list<PluginFindingCountData>  $folders
     * @param  PluginFindingCountData  $changed  those in files changed since the check
     * @param  list<PluginFindingFileData>  $files
     * @param  ListPagePagerData  $pager
     */
    public function __construct(
        public readonly int $total,
        public readonly int $listed,
        #[DataCollectionOf(PluginFindingCountData::class)]
        public readonly array $rules,
        #[DataCollectionOf(PluginFindingCountData::class)]
        public readonly array $folders,
        public readonly PluginFindingCountData $changed,
        #[DataCollectionOf(PluginFindingFileData::class)]
        public readonly array $files,
        public readonly ListPagePagerData $pager,
    ) {}
}
