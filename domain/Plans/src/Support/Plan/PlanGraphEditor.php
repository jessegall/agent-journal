<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use Domain\Tasks\Data\TaskDependencyPair;
use Domain\Tasks\Data\TaskGraphEdge;

/**
 * Suggestions on a plan's graph: a suggestion is asked for and kept, offered with Apply and Undo, and the difference
 * between two sets of waits is worked out for the apply.
 *
 * @deprecated
 */
final readonly class PlanGraphEditor
{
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
}
