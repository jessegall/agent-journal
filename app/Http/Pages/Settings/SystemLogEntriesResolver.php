<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Http\Data\SystemLogItemData;
use App\Http\Filters\SystemLogFilter;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ListPageAddress;
use Override;

/**
 * The newest entries of the system log that the filter and the search leave.
 *
 * @implements PageResolver<list<SystemLogItemData>>
 */
#[ReadsWholeTable('a settings page that searches a log pruned to a set number of rows', ['system_log_entries'])]
final readonly class SystemLogEntriesResolver implements PageResolver
{
    /**
     * How many entries the section shows.
     */
    private const int SHOWN_ENTRIES = 200;

    public function __construct(private ListPageAddress $list) {}

    /**
     * The entries, the one logged last first.
     *
     * @return list<SystemLogItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $query = SystemLogEntry::query()->newestFirst()->containingWords($this->list->searchWords());

        SystemLogFilter::chosenAt($this->list)->filter($query);

        return $query->limit(self::SHOWN_ENTRIES)->get()->map(self::itemOf(...))->values()->all();
    }

    /**
     * The entry as a line of the log.
     */
    private static function itemOf(SystemLogEntry $entry): SystemLogItemData
    {
        return SystemLogItemData::from($entry->asResource());
    }
}
