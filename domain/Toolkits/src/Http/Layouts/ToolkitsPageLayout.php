<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\EntryUsageReader;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The list of toolkits and tools, one type at a time, beside the images they go in.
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
        return new ListQuery(ToolkitEntry::query()->available()->orderedByName());
    }

    #[Override]
    final protected function itemsOf(array $records): array
    {
        return new EntryUsageReader()->itemsOf($records);
    }

    #[Override]
    final protected function topComponent(): Option
    {
        return self::relativeComponent('components/image/UnsavedImages');
    }

    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ToolkitListItem');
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
    final protected function listHref(): string
    {
        return route('toolkits.index');
    }
}
