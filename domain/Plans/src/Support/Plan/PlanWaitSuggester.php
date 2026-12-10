<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Data\TaskGraphSuggestion;

/**
 * Suggests the waits a plan's tasks need: phase order already keeps a later phase back, so a wait on a task of an
 * earlier phase adds nothing, and neither does a wait other waits already imply. It only ever leaves waits out.
 *
 * @deprecated
 */
final readonly class PlanWaitSuggester
{
    /**
     * The waits of the graph at the version that the phases of its tasks do not already imply.
     *
     * @param  array<string, int>  $phaseOf  each task's phase number, by task id
     * @param  list<TaskGraphEdge>  $graphEdges
     */
    public function suggestionFor(array $phaseOf, string $version, array $graphEdges): TaskGraphSuggestion
    {
        $edges = collect($graphEdges)
            ->reject(fn (TaskGraphEdge $edge) => $this->isKeptBackByPhase($edge, $phaseOf))
            ->all();

        $needed = array_values($edges);

        $unimplied = collect($needed)->reject(fn (TaskGraphEdge $edge) => $this->isImplied($edge, $needed))->all();
        $kept = array_values($unimplied);

        return TaskGraphSuggestion::from(['baseVersion' => $version, 'edges' => $kept]);
    }

    /**
     * Whether the task waited on lies in an earlier phase than the task that waits.
     *
     * @param  array<string, int>  $phaseOf
     */
    private function isKeptBackByPhase(TaskGraphEdge $edge, array $phaseOf): bool
    {
        if (! $this->hasPhasesForBothTasks($phaseOf, $edge)) {
            return false;
        }

        return $phaseOf[$edge->prerequisiteId] < $phaseOf[$edge->dependentId];
    }

    /**
     * Whether the other waits already lead from this wait's prerequisite to its dependent.
     *
     * @param  list<TaskGraphEdge>  $edges
     */
    private function isImplied(TaskGraphEdge $edge, array $edges): bool
    {
        $seen = [$edge->prerequisiteId => true];
        $lastShown = [$edge->prerequisiteId];

        while ($lastShown !== []) {
            $next = [];

            foreach ($edges as $other) {
                if ($this->isUnrelatedDependency($other, $edge, $lastShown)) {
                    continue;
                }

                if ($this->hasSameDependent($other, $edge)) {
                    return true;
                }

                if (! $this->hasSeenDependent($seen, $other)) {
                    $seen[$other->dependentId] = true;
                    $next[] = $other->dependentId;
                }
            }

            $lastShown = $next;
        }

        return false;
    }

    private function hasSameDependent(
        TaskGraphEdge $other,
        TaskGraphEdge $edge,
    ): bool {
        return $other->dependentId === $edge->dependentId;
    }

    /** @param  array<array-key, mixed>  $phaseOf */
    private function hasPhasesForBothTasks(array $phaseOf, TaskGraphEdge $edge): bool
    {
        return isset($phaseOf[$edge->prerequisiteId], $phaseOf[$edge->dependentId]);
    }

    /** @param  array<array-key, mixed>  $lastShown */
    private function isUnrelatedDependency(
        TaskGraphEdge $other,
        TaskGraphEdge $edge,
        array $lastShown,
    ): bool {
        return $other === $edge || ! in_array($other->prerequisiteId, $lastShown, true);
    }

    /** @param  array<array-key, mixed>  $seen */
    private function hasSeenDependent(array $seen, TaskGraphEdge $other): bool
    {
        return isset($seen[$other->dependentId]);
    }
}
