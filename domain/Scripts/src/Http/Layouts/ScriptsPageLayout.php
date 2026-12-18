<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Scripts\Models\Script;
use Override;

/**
 * Every script, newest first: the list every script page shows.
 *
 * @extends ListPageLayout<Script>
 */
abstract class ScriptsPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('scripts.title');
    }

    #[Override]
    final protected function query(): ListSource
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
        $primary = PageActionData::post(__('scripts.actions.label'), route('scripts.new'));

        return PageActionSetData::withPrimary($primary);
    }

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

    #[Override]
    final protected function wayLine(): string
    {
        return __('scripts.landing.way_line');
    }
}
