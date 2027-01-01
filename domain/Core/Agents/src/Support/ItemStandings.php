<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Dto\GoalCurrent;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalStanding;

/**
 * The standings of a kind whose goals are few enough to read, for a viewer who may read every one of them.
 */
final class ItemStandings
{
    /**
     * The standing of each target among the goals.
     *
     * @param  list<GoalItem>  $held  the goals of the holders, in the order each holder takes them
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $covered
     * @return array<string, GoalStanding>
     */
    public static function of(array $held, array $targets, array $covered): array
    {
        $standings = [];

        foreach ($targets as $target) {
            $key = $target->record->toText();
            $own = self::goingOn($held, $target->actorId);
            $isHeld = array_any($own, $target->isSameHolding(...));
            $others = self::uncovered($own, $covered);

            $standings[$key] = new GoalStanding(
                $isHeld,
                self::aheadOf($others, $target, $isHeld),
                self::currentOf($others),
            );
        }

        return $standings;
    }

    /**
     * Those goals of the holder it can go on with.
     *
     * @param  list<GoalItem>  $held
     * @param  string  $actorId
     * @return list<GoalItem>
     */
    private static function goingOn(array $held, string $actorId): array
    {
        return array_values(array_filter(
            GoalItem::needed($held),
            static fn (GoalItem $goal): bool => $goal->isActive && $goal->actorId === $actorId,
        ));
    }

    /**
     * Those no message of the agent stands for.
     *
     * @param  list<GoalItem>  $goals
     * @param  list<string>  $covered
     * @return list<GoalItem>
     */
    private static function uncovered(array $goals, array $covered): array
    {
        return collect($goals)
            ->reject(static fn (GoalItem $goal): bool => in_array($goal->record->toText(), $covered, true))
            ->values()
            ->all();
    }

    /**
     * How many come first: those before the target in the order of the kind, or else those that come before it until
     * one does not.
     *
     * @param  list<GoalItem>  $goals
     * @param  GoalItem  $target
     * @param  bool  $isHeld
     * @return int
     */
    private static function aheadOf(array $goals, GoalItem $target, bool $isHeld): int
    {
        $ahead = 0;

        foreach ($goals as $goal) {
            if ($goal->record->equals($target->record) || (! $isHeld && ! $goal->comesBefore($target))) {
                break;
            }

            $ahead++;
        }

        return $ahead;
    }

    /**
     * The first of the goals.
     *
     * @param  list<GoalItem>  $goals
     * @return Option<GoalCurrent>
     */
    private static function currentOf(array $goals): Option
    {
        return Option::fromValue(array_first($goals))->map(static fn (GoalItem $goal): GoalCurrent => new GoalCurrent(
            $goal->record,
            $goal->priority,
            new Some($goal->label->getOrElse($goal->named(GoalItem::NAME_PLACE))),
        ));
    }
}
