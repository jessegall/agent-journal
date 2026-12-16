<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\CatalogEntrySource;
use Domain\Toolkits\Data\ToolkitEntryListItemData;
use Domain\Toolkits\EntrySummaryReader;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The catalogue of kits, tools and install steps, one type at a time, those a profile has on first, and the entry shown
 * beside it.
 *
 * @extends ListPageLayout<ToolkitEntry>
 */
abstract class ToolkitsPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('toolkits.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(ToolkitEntry::query()->available()->enabledFirst()->orderedByName());
    }

    #[Override]
    final protected function itemsOf(array $records): array
    {
        $summaries = new EntrySummaryReader()->summariesOf($records);
        $profileCounts = new CatalogEntrySource()->profileCounts(array_keys($summaries));
        $items = [];

        foreach ($records as $entry) {
            $profileCount = $profileCounts[$entry->key] ?? 0;

            $items[] = ToolkitEntryListItemData::summarized($entry, $summaries[$entry->key], $profileCount);
        }

        return $items;
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(ToolkitListFilter::class);
    }

    #[Override]
    final protected function countsFilters(): bool
    {
        return true;
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Toolkit,
            'title' => __('toolkits.empty_notice.title'),
            'text' => __('toolkits.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function landingLine(): Option
    {
        return new Some(__('toolkits.landing_line'));
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('toolkits.index');
    }
}
