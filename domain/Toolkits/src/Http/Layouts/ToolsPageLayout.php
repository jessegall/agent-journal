<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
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
    final public function title(): string
    {
        return __('toolkits.views.tools');
    }

    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(ToolkitEntry::query()->available()->forType(EntryType::Tool)->orderedByName());
    }

    #[Override]
    protected function itemsOf(array $records): array
    {
        return $this->usage->toolItemsOf($records);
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
        return PageActionSetData::withOptions(self::newToolAction(), [self::archiveAction()]);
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

    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('toolkits.title'), route('toolkits.index'))];
    }
}
