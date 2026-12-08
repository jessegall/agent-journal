<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Actors\Contracts\CurrentActor;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskGraphSource;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Dtos\TaskDependencyPair;

/**
 * Suggestions on a plan's graph: a suggestion is asked for and kept, offered with Apply and Undo, and the difference
 * between two sets of waits is worked out for the apply.
 */
final readonly class PlanGraphEditor
{
    public function __construct(

        private TaskGraphSource $graphs,
        private PlanWaitSuggester $suggester,
        private PlanGraphCache $changes,
        private CurrentActor $actors,

    ) {}

    public function suggest(Plan $plan): void
    {
        $taskIds = $plan->taskIds();
        $graph = $this->graphs->graphOf($plan->id, $taskIds, '', '');

        $this->changes->keepSuggestion($plan->id, $this->actorId(), $this->suggester->suggestionFor($plan, $graph));
    }

    /**
     * The waits of the first list the second does not have, as pairs of tasks.
     *
     * @param  list<TaskGraphEdge>  $edges
     * @param  list<TaskGraphEdge>  $others
     * @return list<TaskDependencyPair>
     */
    public function pairsOnlyIn(array $edges, array $others): array
    {
        $keys = array_map(fn (TaskGraphEdge $edge) => self::waitKeyOf($edge), $others);
        $present = array_flip($keys);

        $missing = collect($edges)->reject(fn (TaskGraphEdge $edge) => isset($present[self::waitKeyOf($edge)]))->all();

        $pairs = array_map(
            fn (TaskGraphEdge $edge) => new TaskDependencyPair($edge->dependentId, $edge->prerequisiteId),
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
