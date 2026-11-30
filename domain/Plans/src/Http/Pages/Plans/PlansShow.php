<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Domain\Plans\Http\Pages\Plans\Partials\PlanWindow;
use Domain\Tasks\Http\Pages\Tasks\Partials\TaskGraphPart;

use App\Support\AssignmentData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Publication\PublicationTab;
use Closure;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Tasks\Data\TaskGraph;

/**
 * One plan's record page: the plans column with the plan in its reader, its label, state and facts, its Tasks tab the
 * paged outline with the plan's start and review, its Graph tab its tasks and their waits; only the opened tab is drawn.
 */
final readonly class PlansShow extends PlansPage
{
    public function __construct(private PlansIndex $index) {}

    /**
     * @param  Closure(): PlanReaderData  $reader  reads the plan's outline and review, only when the Tasks tab is chosen
     * @param  Closure(): TaskGraph  $graph  reads the plan's task graph, only when its tab is chosen
     */
    public function of(
        PlanFiltersData $filters,
        PlanCardData $card,
        string $tab,
        Closure $reader,
        Closure $graph,
    ): DeclaredLayoutData {
        $detail = DetailPage::build()->title($card->title)->finish()
            ->above(LayoutPartData::build()
                ->asText()
                ->key('label')
                ->value("Plan {$card->number} · {$this->percentOf($card)}%")
                ->style('code')
                ->finish())
            ->withFacts(...$this->factsOf($card))
            ->withTabs(
                PublicationTab::deferred(
                    'tasks',
                    'Tasks',
                    fn () => LayoutPartData::build()
                        ->asNative()
                        ->key('reader')
                        ->native(
                            PlanWindow::from(['key' => 'plan-window', 'props' => $reader()]),
                        )
                        ->finish(),
                ),
                PublicationTab::deferred(
                    'graph',
                    'Graph',
                    fn () => LayoutPartData::build()
                        ->asNative()
                        ->key('graph')
                        ->native(
                            TaskGraphPart::from(['key' => 'task-graph', 'props' => $graph()]),
                        )
                        ->finish(),
                ),
            );

        return $this->index->of($filters, [$detail->part($tab)]);
    }

    private function percentOf(PlanCardData $card): int
    {
        if ($card->totalTasks === 0) {
            return 0;
        }

        return (int) round($card->finishedTasks / $card->totalTasks * 100);
    }

    /**
     * The plan's read-only facts: its state, how far its tasks are, its current phase and who holds it.
     *
     * @return list<LayoutRowData>
     */
    private function factsOf(PlanCardData $card): array
    {
        $rows = [
            LayoutRowData::build()->key('state')->label('State')->value($card->status->value)->finish(),
            LayoutRowData::build()
                ->key('tasks')
                ->label('Tasks')
                ->value(
                    $card->totalTasks === 0
                    ? 'No tasks'
                    : "{$card->finishedTasks} of {$card->totalTasks} finished, {$card->cancelledTasks} cancelled",
                )
                ->finish(),
        ];

        if (is_string($card->phase)) {
            $rows[] = LayoutRowData::build()->key('phase')->label('Current phase')->value($card->phase)->finish();
        }

        if ($card->holder instanceof AssignmentData) {
            $rows[] = LayoutRowData::build()
                ->key('holder')
                ->label('Held by')
                ->value($card->holder->name)
                ->finish();
        }

        return $rows;
    }
}
