<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Override;

/**
 * The Tools tab: every tool with the install step it comes from and how many toolkits hold it, and a tool's own page
 * beside it.
 *
 * @extends ToolkitsPageLayout<ToolkitEntry>
 */
abstract class ToolsPageLayout extends ToolkitsPageLayout
{
    #[Override]
    protected function query(): ListQuery
    {
        return new ListQuery(ToolkitEntry::query()->available()->forType(EntryType::Tool)->orderedByName());
    }

    #[Override]
    protected function itemsOf(array $records): array
    {
        return new EntryUsageReader()->toolItemsOf($records);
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
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => EntryType::Tool->icon(),
            'title' => __('toolkits.tools.empty_notice.title'),
            'text' => __('toolkits.tools.empty_notice.text'),
        ]);
    }

    #[Override]
    protected function listHref(): string
    {
        return route('toolkits.tools');
    }

    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withOptions(self::newToolAction(), [
            ToolkitArchiveFormData::action(),
        ]);
    }

    #[Override]
    protected function tabLine(): string
    {
        return __('toolkits.tools.tab_line');
    }

    #[Override]
    protected function viewRoute(): string
    {
        return 'toolkits.tools';
    }
}
