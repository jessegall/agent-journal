<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansStore;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every plan, newest number first: the list every plan page shows.
 *
 * @extends ListPageLayout<Plan>
 */
abstract class PlansPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(PlansStore::class)]
    public PlansStore $plans;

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

    final protected function query(): Builder
    {
        return $this->plans->listQuery();
    }

    /**
     * The notice shown while there are no plans.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Plan, 'No plans yet', 'A plan orders tasks into phases toward one goal.');
    }

    final protected function listHref(): string
    {
        return route('plans.index');
    }
}
