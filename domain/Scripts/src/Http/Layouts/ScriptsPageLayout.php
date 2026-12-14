<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Scripts\Models\Script;
use Override;
use PhpOption\Option;

/**
 * Every script, newest first: the list every script page shows.
 *
 * @extends ListPageLayout<Script>
 */
abstract class ScriptsPageLayout extends ListPageLayout
{
    #[Override]
    final protected function title(): string
    {
        return __('scripts.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Script::query()->global()->newestFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Command,
            'title' => __('scripts.empty_notice.title'),
            'text' => __('scripts.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::visit(__('scripts.actions.label'), route('scripts.new'));

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The offer to go on with a new script the browser still holds, above the list.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function topComponent(): Option
    {
        return self::relativeComponent('components/reader/ScriptDraftContinue');
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('scripts.index');
    }
}
