<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Progress\LayoutProgressData;
use App\Http\Components\Collection\LayoutRowData;
use Domain\Plans\Data\PhaseCheckData;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Data\PhaseTasksPartData;
use Domain\Plans\Data\PlanFiltersData;

/**
 * One phase of a plan read beside the plans column: its plan, whether checks may run now, the Current phase marker,
 * its counted progress, its latest check receipt and its tasks a page at a time; an empty phase leads back to its plan.
 */
final readonly class PlansPhasesShow extends PlansPage
{
    private const string CURRENT_RULE = 'The first phase with fewer finished tasks than tasks, '
        .'or the last phase when all are finished.';

    public function __construct(private PlansIndex $index) {}

    public function of(PlanFiltersData $filters, PhaseReaderData $phase): DeclaredLayoutData
    {
        $plan = route('plans.plan', ['plan' => $phase->planNumber], false);

        $reader = DetailPage::build()->title($phase->title)->finish()
            ->above(
                LayoutPartData::build()
                    ->asText()
                    ->key('place')
                    ->value("Plan {$phase->planNumber}, phase {$phase->number}")
                    ->style('muted')
                    ->finish(),
                LayoutPartData::build()
                    ->asAction()
                    ->key('plan')
                    ->label($phase->planTitle)
                    ->action(LayoutActionData::build()->href($plan)->finish())
                    ->style('ghost')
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
                LayoutPartData::build()
                    ->asNative()
                    ->key('tasks')
                    ->native(LayoutNativeData::build()
                        ->component('plans/PhaseTasksPart')
                        ->props(new PhaseTasksPartData($phase->number, $phase->tasks))
                        ->finish())
                    ->finish(),
                ...$this->backOf($phase, $plan),
            ]);

        return $this->index->of($filters, [$reader->part()]);
    }

    /**
     * @return list<LayoutPartData>
     */
    private function currentOf(PhaseReaderData $phase): array
    {
        if (! $phase->isCurrent) {
            return [];
        }

        return [
            LayoutPartData::build()->asText()->key('current')->value('Current phase')->style('plain')->finish(),
            LayoutPartData::build()->asText()->key('current-rule')->value(self::CURRENT_RULE)->style('muted')->finish(),
        ];
    }

    private function progressOf(PhaseReaderData $phase): LayoutPartData
    {
        return LayoutPartData::build()
            ->asProgress()
            ->key('progress')
            ->style('counted')
            ->text($this->progressText($phase->finishedTasks, $phase->cancelledTasks, $phase->totalTasks))
            ->progress(LayoutProgressData::build()
                ->value($phase->finishedTasks)
                ->max($phase->totalTasks)
                ->label("phase {$phase->number}")
                ->unit('finished')
                ->finish())
            ->finish();
    }

    private function receiptOf(PhaseReaderData $phase): LayoutPartData
    {
        $receipt = $phase->checkReceipt;

        if (! $receipt instanceof PhaseCheckData) {
            return LayoutPartData::build()
                ->asText()
                ->key('receipt')
                ->value('Check receipt: None yet')
                ->style('muted')
                ->finish();
        }

        $when = $receipt->isAfterLastChange ? 'after the last task change' : 'before a later task change';

        return LayoutPartData::build()
            ->asTime()
            ->key('receipt')
            ->label("Check receipt: {$receipt->operation}, {$receipt->outcome}, {$when}")
            ->detail($receipt->recordedAt)
            ->finish();
    }

    /**
     * @return list<LayoutPartData>
     */
    private function backOf(PhaseReaderData $phase, string $plan): array
    {
        if ($phase->totalTasks !== 0) {
            return [];
        }

        return [LayoutPartData::build()
            ->asAction()
            ->key('back')
            ->label('Back to its plan')
            ->action(LayoutActionData::build()->href($plan)->finish())
            ->finish()];
    }
}
