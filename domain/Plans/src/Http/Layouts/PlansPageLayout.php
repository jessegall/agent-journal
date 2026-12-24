<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ListPageItemData;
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
use Domain\Plans\Support\PlanProgressReader;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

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

    #[Hidden, FromContainer(PlanProgressReader::class)]
    public PlanProgressReader $progress;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('plans.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Plan::query()->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function statusType(): Option
    {
        return new Some(PlanStatus::class);
    }

    /**
     * The items of one page of plans, with the counts of their tasks read for all of them at once.
     *
     * @param  list<Plan>  $records
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        $this->progress->count($records);

        return parent::itemsOf($records);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Flag, __('plans.empty_notice.title'), __('plans.empty_notice.text'));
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
            CreationFieldData::text(
                'title',
                __('plans.creation_forms.label.title'),
                __('plans.creation_forms.placeholder.title'),
            ),
            CreationFieldData::multiline(
                'brief',
                __('plans.creation_forms.label.brief'),
                __('plans.creation_forms.placeholder.brief'),
            ),
        ];

        $title = __('plans.creation_forms.title');
        $submit = __('plans.creation_forms.submit');

        return [CreationFormData::forCommand(CreatePlanCommand::class, $title, $fields, $submit)];
    }

    /**
     * Writing a plan, on the landing page.
     */
    #[Override]
    final protected function ways(): array
    {
        $dialog = DialogReferenceData::to(CreatePlanCommand::class);

        $way = WayData::dialog(Icon::Flag, $dialog, __('plans.landing.write.label'), __('plans.landing.write.line'));

        return [$way];
    }

    /**
     * How many plans are started and how many are drafts.
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $started = Plan::query()->withStatuses(PlanStatus::Started)->count();
        $drafts = Plan::query()->withStatuses(PlanStatus::Draft)->count();

        return new Some(trans_choice('plans.landing.line', $drafts, ['started' => $started]));
    }

    /**
     * The plans that await approval, the approved and started ones with how far they came, the drafts, and the plans that ended last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $awaiting = $this->linesWith(PlanStatus::AwaitingApproval);
        $started = $this->linesWith(PlanStatus::Started, PlanStatus::Approved);
        $drafts = $this->linesWith(PlanStatus::Draft);
        $ended = $this->linesWith(PlanStatus::Completed, PlanStatus::Cancelled);

        return [
            ReaderSectionData::counted(__('plans.landing.awaiting_approval'), $awaiting),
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
     * {@inheritDoc}
     */
    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/PlanItem');
    }

    /**
     * The action that opens the dialog of a new plan.
     */
    private static function newPlanAction(): PageActionData
    {
        return PageActionData::draft(__('plans.actions.label'), DialogReferenceData::to(CreatePlanCommand::class));
    }

    /**
     * A plan as a line of the landing page: its title, its number and progress under it, and Open.
     */
    private static function lineOf(Plan $plan): ReaderLineData
    {
        $open = PageActionData::visit(__('plans.landing.open'), route('plans.show', $plan->id));

        $line = __('plans.landing.plan_line', [
            'number' => $plan->number,
            'progress' => $plan->progressLine(),
        ]);

        return ReaderLineData::withLineAndAction($plan->title, $line, $open);
    }

    /**
     * The few plans in one of the statuses changed last, as lines of the landing page.
     *
     * @param  PlanStatus  ...$statuses
     * @return list<ReaderLineData>
     */
    private function linesWith(PlanStatus ...$statuses): array
    {
        $plans = Plan::query()->withStatuses(...$statuses)->lastChangedFirst(self::LANDING_MAXIMUM)->get();

        $this->progress->count($plans->values()->all());

        return $plans->map(self::lineOf(...))->values()->all();
    }
}
