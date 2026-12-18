<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Override;

/**
 * The Toolkits view: every toolkit and tool, with its filters, and a toolkit's own page beside it.
 *
 * @extends ToolkitsPageLayout<ToolkitEntry>
 */
abstract class ToolkitCataloguePageLayout extends ToolkitsPageLayout
{
    #[Override]
    protected function query(): ListQuery
    {
        return new ListQuery(ToolkitEntry::query()->available()->orderedByName());
    }

    #[Override]
    protected function itemsOf(array $records): array
    {
        return new EntryUsageReader()->itemsOf($records);
    }

    #[Override]
    protected function topComponent(): Option
    {
        return self::relativeComponent('components/image/UnsavedImages');
    }

    #[Override]
    protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ToolkitListItem');
    }

    #[Override]
    protected function filterType(): Option
    {
        return new Some(ToolkitListFilter::class);
    }

    #[Override]
    protected function countsFilters(): bool
    {
        return true;
    }

    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Toolbox,
            'title' => __('toolkits.empty_notice.title'),
            'text' => __('toolkits.empty_notice.text'),
        ]);
    }

    #[Override]
    protected function listHref(): string
    {
        return route('toolkits.catalogue');
    }

    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withOptions(ToolkitEditorData::action(ToolkitEditorData::CREATE), [
            ToolkitArchiveFormData::action(),
        ]);
    }

    #[Override]
    protected function wayLine(): string
    {
        return __('toolkits.landing.way_line');
    }

    #[Override]
    protected function viewRoute(): string
    {
        return 'toolkits.catalogue';
    }
}
