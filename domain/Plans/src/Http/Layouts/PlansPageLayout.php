<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every plan, newest number first: the list every plan page shows.
 *
 * @extends ListPageLayout<Plan>
 */
abstract class PlansPageLayout extends ListPageLayout
{
    public function __construct(protected readonly PlansDomain $plans) {}

    final protected function component(): string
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
     * The list item for a plan, linking to its page.
     *
     * @param  Plan  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('plans.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Plan);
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
