<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use Domain\Plans\Models\Plan;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Data\TaskGraphSuggestion;

/**
 * Suggests the waits a plan's tasks need: phase order already keeps a later phase back, so a wait on a task of an
 * earlier phase adds nothing, and neither does a wait other waits already imply. It only ever leaves waits out.
 */
final readonly class PlanWaitSuggester
{
    public function suggestionFor(Plan $plan, TaskGraph $graph): TaskGraphSuggestion
    {
        $phaseOf = $plan->phaseNumbersByTask();

        $edges = collect($graph->edges)->reject(fn (TaskGraphEdge $edge) => $this->isKeptBackByPhase($edge, $phaseOf))->all();

        $needed = array_values($edges);

        $unimplied = collect($needed)->reject(fn (TaskGraphEdge $edge) => $this->isImplied($edge, $needed))->all();
        $kept = array_values($unimplied);

        return TaskGraphSuggestion::from(['baseVersion' => $graph->version, 'edges' => $kept]);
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
        \Domain\Tasks\Data\TaskGraphEdge $other,
        \Domain\Tasks\Data\TaskGraphEdge $edge,
    ): bool
    {
        return $other->dependentId === $edge->dependentId;
    }

    /** @param  array<array-key, mixed>  $phaseOf */
    private function hasPhasesForBothTasks(array $phaseOf, \Domain\Tasks\Data\TaskGraphEdge $edge): bool
    {
        return isset($phaseOf[$edge->prerequisiteId], $phaseOf[$edge->dependentId]);
    }

    /** @param  array<array-key, mixed>  $lastShown */
    private function isUnrelatedDependency(
        \Domain\Tasks\Data\TaskGraphEdge $other,
        \Domain\Tasks\Data\TaskGraphEdge $edge,
        array $lastShown,
    ): bool
    {
        return $other === $edge || ! in_array($other->prerequisiteId, $lastShown, true);
    }

    /** @param  array<array-key, mixed>  $seen */
    private function hasSeenDependent(array $seen, \Domain\Tasks\Data\TaskGraphEdge $other): bool
    {
        return isset($seen[$other->dependentId]);
    }
}
