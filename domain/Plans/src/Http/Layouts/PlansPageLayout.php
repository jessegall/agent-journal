<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Plans\Models\Plan;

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
    final public function component(): string
    {
        return 'plans/Index';
    }

    /**
     * The title of the plans list.
     */
    final protected function title(): string
    {
        return 'Plans';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Plan::query()->newestNumberFirst()->withTaskProgress());
    }

    /**
     * The notice shown while there are no plans.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Flag,
            'title' => 'No plans yet',
            'text' => 'A plan puts tasks in order, step by step toward one goal.',
        ]);
    }

    final protected function listHref(): string
    {
        return route('plans.index');
    }
}
