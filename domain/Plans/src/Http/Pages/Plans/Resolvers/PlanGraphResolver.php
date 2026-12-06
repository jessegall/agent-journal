<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Plans\Http\Pages\Plans\PlanGraphPage;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraph;
use Illuminate\Container\Attributes\Scoped;

/**
 * The plan's Graph tab: its tasks as a graph, with the node the address chooses and what may be changed in it.
 *
 * @extends PageDataResolver<TaskGraph>
 */
#[Scoped]
final class PlanGraphResolver extends PageDataResolver
{
    public function __construct(
        private readonly PlanRequest $request,
        private readonly TaskGraphQuery $graphs,
        private readonly PlanGraphEditor $editing,
    ) {}

    protected function resolveValue(): TaskGraph
    {
        $plan = Plan::query()->findOrFail($this->request->targetId());
        $number = (string) $plan->number;
        $address = route(PlanGraphPage::ROUTE, ['plan' => $number], false);
        $taskIds = PhaseTaskResolver::taskIdsForPlan($plan->id)->resolve();
        $graph = $this->graphs->graphOf($plan->id, $taskIds, $this->request->selectedNode(), $address);

        return $this->editing->offered($graph, $number);
    }
}
