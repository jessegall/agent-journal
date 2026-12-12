<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Every plan, newest number first: the list every plan page shows.
 *
 * @extends ListPageLayout<Plan>
 */
abstract class PlansPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'plans/Index';
    }

    /**
     * The title of the plans list.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Plans';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Plan::query()->newestNumberFirst()->withTaskProgress());
    }

    /**
     * The notice shown while there are no plans.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Flag,
            'title' => 'No plans yet',
            'text' => 'A plan puts tasks in order, step by step toward one goal.',
        ]);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('plans.index');
    }
}
