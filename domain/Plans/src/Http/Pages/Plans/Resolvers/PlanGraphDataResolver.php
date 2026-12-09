<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\PageDataResolver;
use Domain\Plans\Data\PlanGraphUndo;
use Domain\Plans\Http\Pages\Plans\PlanGraphPage;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanGraphChange;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphNode;
use Domain\Tasks\Data\TaskGraphSuggestion;
use Domain\Tasks\Http\Support\TaskGraphSource;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The plan's Graph tab: its tasks as a graph, with the node the address chooses and what may be changed in it.
 *
 * @extends PageDataResolver<TaskGraph>
 */
#[Scoped]
final class PlanGraphDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly PlanRequest $request,
        private readonly TaskGraphSource $graphs,
        private readonly CurrentActor $actors,
    ) {}

    protected function resolveValue(): TaskGraph
    {
        $plan = PlanResolver::one($this->request->targetId())->resolve()->loadMissing('graphChanges');
        $number = (string) $plan->number;
        $address = route(PlanGraphPage::ROUTE, ['plan' => $number], false);
        $taskIds = $plan->taskIds();
        $graph = $this->graphs->graphOf($plan->id, $taskIds, $this->request->selectedNode(), $address);

        return $this->offered($plan, $graph, $number);
    }

    /**
     * The graph as the reader offers it: with Suggest and Apply, the kept suggestion and Undo while one is kept, for an
     * actor who may change the waits of at least one of its tasks; as it is for anyone else.
     */
    private function offered(Plan $plan, TaskGraph $graph, string $number): TaskGraph
    {
        $canChange = array_filter($graph->nodes, fn (TaskGraphNode $node) => $node->canEditWaits) !== [];

        if (! $canChange) {
            return $graph;
        }

        return $this->withEditingOptions($plan, $graph, $number);
    }

    private function withEditingOptions(Plan $plan, TaskGraph $graph, string $number): TaskGraph
    {
        $change = $plan->graphChangeOf($this->actors->actor());

        $destinations = [
            'suggest' => route('plans.suggest-waits', ['plan' => $number], false),
            'apply' => route('plans.apply-waits', ['plan' => $number], false),
        ];

        if ($change->flatMap($this->usableUndoOf(...))->isDefined()) {
            $destinations['undo'] = route('plans.undo-waits', ['plan' => $number], false);
        }

        $offered = [
            ...$graph->toArray(),
            'destinations' => $destinations,
        ];

        $suggestion = $change->flatMap($this->usableSuggestionOf(...));

        if ($suggestion->isDefined()) {
            $offered['suggestion'] = $suggestion->get()->toArray();
        }

        return TaskGraph::from($offered);
    }

    /**
     * @return Option<PlanGraphUndo>
     */
    private function usableUndoOf(PlanGraphChange $change): Option
    {
        return $change->usable_undo;
    }

    /**
     * @return Option<TaskGraphSuggestion>
     */
    private function usableSuggestionOf(PlanGraphChange $change): Option
    {
        return $change->usable_suggestion;
    }
}
