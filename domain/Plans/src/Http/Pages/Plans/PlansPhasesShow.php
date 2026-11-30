<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Progress\Enums\ProgressStyle;
use App\Http\Components\Progress\LayoutProgress;
use App\Http\Components\Progress\LayoutProgressData;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use Domain\Plans\Data\PhaseCheckData;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Data\PhaseTasksPartData;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Pages\Plans\Partials\PhaseTasksPart;

/**
 * One phase of a plan read beside the plans column: its plan, whether checks may run now, the Current phase marker,
 * its counted progress, its latest check receipt and its tasks a page at a time; an empty phase leads back to its plan.
 */
final readonly class PlansPhasesShow extends PlansPage
{
    private const string CURRENT_RULE = 'The first phase with fewer finished tasks than tasks, '
        .'or the last phase when all are finished.';

    public function __construct(private PlansIndex $index) {}

    public function of(PlanFiltersData $filters, PhaseReaderData $phase): LayoutTree
    {
        $plan = route('plans.plan', ['plan' => $phase->planNumber], false);

        $reader = DetailPage::build()->title($phase->title)->finish()
            ->above(
                LayoutText::build()
                    ->key('place')
                    ->text("Plan {$phase->planNumber}, phase {$phase->number}")
                    ->style(TextStyle::Muted)
                    ->finish(),
                LayoutAction::build()
                    ->key('plan')
                    ->label($phase->planTitle)
                    ->action(LayoutActionData::build()->href($plan)->finish())
                    ->style(ActionStyle::Ghost)
                    ->finish(),
            )
            ->withFacts(LayoutRowData::build()
                ->key('checks')
                ->label('Can run checks')
                ->value($phase->canRunChecks ? 'Yes' : 'Not yet: open or started tasks hold them')
                ->finish())
            ->withStanding(...[
                ...$this->currentOf($phase),
                $this->progressOf($phase),
                $this->receiptOf($phase),
                PhaseTasksPart::from([
                    'key' => 'tasks',
                    'props' => new PhaseTasksPartData($phase->number, $phase->tasks),
                ]),
                ...$this->backOf($phase, $plan),
            ]);

        return $this->index->of($filters, [$reader->part()]);
    }

    /**
     * @return list<Component>
     */
    private function currentOf(PhaseReaderData $phase): array
    {
        if (! $phase->isCurrent) {
            return [];
        }

        return [
            LayoutText::build()->key('current')->text('Current phase')->style(TextStyle::Plain)->finish(),
            LayoutText::build()->key('current-rule')->text(self::CURRENT_RULE)->style(TextStyle::Muted)->finish(),
        ];
    }

    private function progressOf(PhaseReaderData $phase): Component
    {
        return LayoutProgress::build()
            ->key('progress')
            ->style(ProgressStyle::Counted)
            ->text($this->progressText($phase->finishedTasks, $phase->cancelledTasks, $phase->totalTasks))
            ->progress(LayoutProgressData::build()
                ->value($phase->finishedTasks)
                ->max($phase->totalTasks)
                ->label("phase {$phase->number}")
                ->unit('finished')
                ->finish())
            ->finish();
    }

    private function receiptOf(PhaseReaderData $phase): Component
    {
        $receipt = $phase->checkReceipt;

        if (! $receipt instanceof PhaseCheckData) {
            return LayoutText::build()
                ->key('receipt')
                ->text('Check receipt: None yet')
                ->style(TextStyle::Muted)
                ->finish();
        }

        $when = $receipt->isAfterLastChange ? 'after the last task change' : 'before a later task change';

        return LayoutText::build()
            ->asTime()
            ->key('receipt')
            ->text("Check receipt: {$receipt->operation}, {$receipt->outcome}, {$when}")
            ->detail($receipt->recordedAt)
            ->finish();
    }

    /**
     * @return list<Component>
     */
    private function backOf(PhaseReaderData $phase, string $plan): array
    {
        if ($phase->totalTasks !== 0) {
            return [];
        }

        return [LayoutAction::build()
            ->key('back')
            ->label('Back to its plan')
            ->action(LayoutActionData::build()->href($plan)->finish())
            ->finish()];
    }
}
