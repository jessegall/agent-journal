<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Actors\Contracts\CurrentActor;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Data\TaskGraphNode;
use Domain\Tasks\Dtos\TaskWaitPair;

/**
 * Suggestions on a plan's graph: a suggestion is asked for and kept, offered with Apply and Undo, and the difference
 * between two sets of waits is worked out for the apply.
 */
final readonly class PlanGraphEditor
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskGraphQuery $graphs,
        private PlanWaitSuggester $suggester,
        private PlanGraphCache $changes,
        private CurrentActor $actors,

    ) {}

    public function suggest(Plan $plan): void
    {
        $taskIds = $this->task->taskIdsForPlan($plan->id)->resolve();
        $graph = $this->graphs->graphOf($plan->id, $taskIds, '', '');

        $this->changes->keepSuggestion($plan->id, $this->actorId(), $this->suggester->suggestionFor($graph));
    }

    /**
     * The graph as the reader offers it: with Suggest and Apply, the kept suggestion and Undo while one is kept, for an
     * actor who may change the waits of at least one of its tasks; as it is for anyone else.
     */
    public function offered(TaskGraph $graph, string $number): TaskGraph
    {
        $canChange = array_filter($graph->nodes, fn (TaskGraphNode $node) => $node->canEditWaits) !== [];

        if (! $canChange) {
            return $graph;
        }

        $actorId = $this->actorId();

        $destinations = [
            'suggest' => route('plans.suggest-waits', ['plan' => $number], false),
            'apply' => route('plans.apply-waits', ['plan' => $number], false),
        ];

        if ($this->changes->undo($graph->planId, $actorId)->isDefined()) {
            $destinations['undo'] = route('plans.undo-waits', ['plan' => $number], false);
        }

        $offered = [
            ...$graph->toArray(),
            'destinations' => $destinations,
        ];

        foreach ($this->changes->suggestion($graph->planId, $actorId) as $suggestion) {
            $offered['suggestion'] = $suggestion->toArray();
        }

        return TaskGraph::from($offered);
    }

    /**
     * The waits of the first list the second does not have, as pairs of tasks.
     *
     * @param  list<TaskGraphEdge>  $edges
     * @param  list<TaskGraphEdge>  $others
     * @return list<TaskWaitPair>
     */
    public function pairsOnlyIn(array $edges, array $others): array
    {
        $keys = array_map(fn (TaskGraphEdge $edge) => self::waitKeyOf($edge), $others);
        $present = array_flip($keys);

        $missing = collect($edges)->reject(fn (TaskGraphEdge $edge) => isset($present[self::waitKeyOf($edge)]))->all();

        $pairs = array_map(
            fn (TaskGraphEdge $edge) => new TaskWaitPair($edge->dependentId, $edge->prerequisiteId),
            $missing,
        );

        return array_values($pairs);
    }

    private static function waitKeyOf(TaskGraphEdge $edge): string
    {
        return "{$edge->prerequisiteId}>{$edge->dependentId}";
    }

    private function actorId(): string
    {
        return $this->actors->actor()->id;
    }
}
