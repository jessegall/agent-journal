<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Domain\Core\Agents\Dto\GoalItem;

/**
 * Puts the goals of every kind in one order: those the agent can go on with first, then the rest, each kind keeping the
 * order of its own.
 */
final class HeldGoalOrder
{
    /**
     * The goals of all kinds as one list.
     *
     * @param  list<list<GoalItem>>  $kinds  the goals of each kind, in the order of that kind
     * @return list<GoalItem>
     */
    public static function of(array $kinds): array
    {
        $active = array_map(self::activeOf(...), $kinds);
        $others = array_map(self::inactiveOf(...), $kinds);

        return [...self::merged($active), ...self::merged($others)];
    }

    /**
     * Those the agent can go on with now.
     *
     * @param  list<GoalItem>  $goals
     * @return list<GoalItem>
     */
    private static function activeOf(array $goals): array
    {
        return array_values(array_filter($goals, static fn (GoalItem $goal): bool => $goal->isActive));
    }

    /**
     * Those it can't go on with now.
     *
     * @param  list<GoalItem>  $goals
     * @return list<GoalItem>
     */
    private static function inactiveOf(array $goals): array
    {
        return collect($goals)->reject(static fn (GoalItem $goal): bool => $goal->isActive)->values()->all();
    }

    /**
     * The lists as one, the head that comes first taken each time.
     *
     * @param  list<list<GoalItem>>  $lists
     * @return list<GoalItem>
     */
    private static function merged(array $lists): array
    {
        $ordered = [];
        $lists = array_values(array_filter($lists));

        while ($lists !== []) {
            $next = 0;

            foreach ($lists as $index => $goals) {
                if ($goals[0]->comesBefore($lists[$next][0])) {
                    $next = $index;
                }
            }

            $ordered[] = array_shift($lists[$next]);

            $lists = array_values(array_filter($lists));
        }

        return $ordered;
    }
}
