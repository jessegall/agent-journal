<?php

declare(strict_types=1);

namespace Domain\Plans\Examples;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\ExampleAddress;
use App\Http\Examples\ListPageExample;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\RecordMenu;
use Domain\Plans\Data\PlanActionsData;
use Domain\Plans\Data\PlanListItemData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Override;

/**
 * The plans page with the made-up work of a bakery.
 */
#[ExampleOf(PlansIndexPage::class)]
final class PlansExample extends ListPageExample
{
    public function __construct(ExampleAddress $address, private readonly ExamplePlanList $plans)
    {
        parent::__construct($address);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        return array_map(self::itemOf(...), $this->plans->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function landing(): ListLandingData
    {
        $drafts = count($this->plans->withStatus(PlanStatus::Draft));
        $started = count($this->plans->withStatus(PlanStatus::Started));

        return ListLandingData::from([
            'line' => trans_choice('plans.landing.line', $drafts, ['started' => $started]),
            'sections' => [
                $this->sectionOf(__('plans.landing.awaiting_approval'), PlanStatus::AwaitingApproval),
                $this->sectionOf(__('plans.landing.started'), PlanStatus::Started),
                $this->sectionOf(__('plans.landing.drafts'), PlanStatus::Draft),
                $this->sectionOf(__('plans.landing.ended'), PlanStatus::Completed),
            ],
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reader(): Option
    {
        return new Some(PageComponentData::ofPage(PlanShowPage::class, PlanShowPage::READER));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedPage(): Option
    {
        return new Some(PlanShowPage::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionsOf(string $key): Option
    {
        return $this->plans->find($key)->map(
            static fn (ExamplePlan $plan): RecordActionsData => PlanActionsData::ofStatus($plan->status, $plan->id()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openedValues(string $key): array
    {
        return $this->plans->find($key)->map(self::valuesOf(...))->getOrElse([]);
    }

    /**
     * The values of the page of one plan.
     *
     * @param  ExamplePlan  $plan
     * @return array<string, mixed>
     */
    private static function valuesOf(ExamplePlan $plan): array
    {
        $actions = PlanActionsData::ofStatus($plan->status, $plan->id());

        return [
            ...self::recordParts($plan->id(), $actions),
            'reader' => self::readerOf($plan),
            'phases' => $plan->toPhases(),
        ];
    }

    /**
     * What the plan says of itself.
     */
    private static function readerOf(ExamplePlan $plan): RecordReaderData
    {
        $meta = __('plans.from_plan.with_meta', ['number' => $plan->number]);

        $standing = __('plans.progress_line.with_status', [
            'status' => $plan->status->label(),
            'progress' => $plan->progress()->line,
        ]);

        return RecordReaderData::ofStatus($plan->title(), Icon::Flag, $plan->status->iconStatus(), $meta)
            ->withBodyTitle(__('plans.reader.brief'))
            ->withFact($standing)
            ->withMarkdownBody($plan->brief())
            ->withMenuReference(MenuReferenceData::to(RecordMenu::class, $plan->id()));
    }

    /**
     * The plan as an item of the list.
     */
    private static function itemOf(ExamplePlan $plan): ListPageItemData
    {
        $label = __('plans.list_item.from_plan.label', [
            'number' => $plan->number,
            'title' => $plan->title(),
        ]);

        $progress = $plan->progress();

        $item = PlanListItemData::from([
            'key' => $plan->id(),
            'label' => $label,
            'line' => $progress->line,
            'progress' => $progress,
        ]);

        return $item
            ->withIconStatus($plan->status->iconStatus(), $plan->status->label())
            ->withSection($plan->status->group()->key);
    }

    /**
     * A section of the landing page with a line for each plan in the status.
     */
    private function sectionOf(string $title, PlanStatus $status): ReaderSectionData
    {
        return ReaderSectionData::counted($title, array_map($this->lineOf(...), $this->plans->withStatus($status)));
    }

    /**
     * The plan as a line of the landing page.
     */
    private function lineOf(ExamplePlan $plan): ReaderLineData
    {
        $line = __('plans.landing.plan_line', [
            'number' => $plan->number,
            'progress' => $plan->progress()->line,
        ]);

        return ReaderLineData::withLineAndAction(
            $plan->title(),
            $line,
            $this->open(__('plans.landing.open'), $plan->key),
        );
    }
}
