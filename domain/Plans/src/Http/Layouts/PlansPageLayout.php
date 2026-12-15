<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every plan, newest number first: the list every plan page shows.
 *
 * @extends ListPageLayout<Plan>
 */
abstract class PlansPageLayout extends ListPageLayout
{
    /**
     * The most plans a section of the landing page lists.
     */
    private const int LANDING_MAXIMUM = 5;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function title(): string
    {
        return __('plans.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Plan::query()->newestNumberFirst()->withTaskProgress());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Flag,
            'title' => __('plans.empty_notice.title'),
            'text' => __('plans.empty_notice.text'),
        ]);
    }

    /**
     * The primary action: a new plan, which an agent may draft.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(self::newPlanAction());
    }

    /**
     * The dialog of a new plan.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('plans.creation_forms.label.title'), __('plans.creation_forms.placeholder.title')),
            CreationFieldData::multiline('brief', __('plans.creation_forms.label.brief'), __('plans.creation_forms.placeholder.brief')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreatePlanCommand::class);
        $form = CreationFormData::of('plans.create', __('plans.creation_forms.title'), $fields, __('plans.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    /**
     * Writing a plan, or asking an agent to draft one, on the start and landing pages.
     */
    #[Override]
    final protected function ways(): array
    {
        $writeAction = PageActionData::dialog(__('plans.landing.write.label'), 'plans.create');
        $draftAction = PageActionData::draft(__('plans.landing.ask.label'), 'plans.create');

        return [
            WayData::of(Icon::Flag, $writeAction, __('plans.landing.write.line')),
            WayData::of(Icon::Agents, $draftAction, __('plans.landing.ask.line')),
        ];
    }

    /**
     * How many plans are started and how many are drafts.
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $started = Plan::query()->withStatuses(PlanStatus::Started)->count();
        $drafts = Plan::query()->withStatuses(PlanStatus::Draft)->count();

        return new Some(__('plans.landing.line', ['started' => $started, 'drafts' => $drafts]));
    }

    /**
     * The started plans with how far they came, the drafts, and the plans that ended last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $started = self::linesWith(PlanStatus::Started);
        $drafts = self::linesWith(PlanStatus::Draft);
        $ended = self::linesWith(PlanStatus::Completed, PlanStatus::Cancelled);

        return [
            ReaderSectionData::counted(__('plans.landing.started'), $started),
            ReaderSectionData::counted(__('plans.landing.drafts'), $drafts),
            ReaderSectionData::counted(__('plans.landing.ended'), $ended),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('plans.index');
    }

    /**
     * The action that opens the dialog of a new plan.
     */
    private static function newPlanAction(): PageActionData
    {
        return PageActionData::draft(__('plans.actions.label'), 'plans.create');
    }

    /**
     * A plan as a line of the landing page: its title, its number and progress under it, and Open.
     */
    private static function lineOf(Plan $plan): ReaderLineData
    {
        $open = PageActionData::visit(__('plans.landing.open'), route('plans.show', $plan->id));
        $line = __('plans.landing.plan_line', ['number' => $plan->number, 'progress' => $plan->progressLine()]);

        return ReaderLineData::withLineAndAction($plan->title, $line, $open);
    }

    /**
     * The few plans in one of the statuses changed last, as lines of the landing page.
     *
     * @param  PlanStatus  ...$statuses
     * @return list<ReaderLineData>
     */
    private static function linesWith(PlanStatus ...$statuses): array
    {
        $plans = Plan::query()
            ->withStatuses(...$statuses)
            ->withTaskProgress()
            ->lastChangedFirst(self::LANDING_MAXIMUM)
            ->get();

        return $plans->map(self::lineOf(...))->values()->all();
    }
}
