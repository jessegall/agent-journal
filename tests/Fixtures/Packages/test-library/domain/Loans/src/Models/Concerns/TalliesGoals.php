<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Models\Concerns;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\GoalItem;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Tallies the loans of some holders against the goals asked about, in one query however many there are.
 */
trait TalliesGoals
{
    /**
     * Selects for each target whether it is held and how many loans come before it, and for each holder the loan it is
     * at.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $holderIds
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $covered  the records that messages stand for, which count for nobody
     */
    #[Scope]
    protected function tallied(Builder $query, array $holderIds, array $targets, array $covered): void
    {
        $coveredIds = self::loanIdsOf($covered);

        self::selectTargets($query, $targets, $coveredIds);
        self::selectCurrent($query, $holderIds, $coveredIds);
    }

    /**
     * Selects the two columns of each target.
     *
     * @param  Builder<self>  $query
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $coveredIds
     */
    private static function selectTargets(Builder $query, array $targets, array $coveredIds): void
    {
        $free = self::uncoveredConditionOf($coveredIds);

        foreach ($targets as $number => $target) {
            [$before, $values] = self::beforeOf($target);

            self::selectBound($query,
                "count(*) filter (where holder_actor_id = ? and {$free} and {$before}) as ahead_{$number}",
                [$target->actorId, ...$coveredIds, ...$values],
            );

            self::selectBound($query,
                "bool_or(id = ? and holder_actor_id = ? and holder_revision = ?) as held_{$number}",
                [$target->record->id, $target->actorId, $target->holderRevision],
            );
        }
    }

    /**
     * Selects the id, title and priority of the loan each holder is at.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $holderIds
     * @param  list<string>  $coveredIds
     */
    private static function selectCurrent(Builder $query, array $holderIds, array $coveredIds): void
    {
        $free = self::uncoveredConditionOf($coveredIds);

        foreach ($holderIds as $number => $holderId) {
            foreach (['id', 'title', 'priority'] as $column) {
                self::selectBound($query,
                    "(array_agg({$column} order by priority desc, id) "
                        ."filter (where holder_actor_id = ? and {$free}))[1] as {$column}_{$number}",
                    [$holderId, ...$coveredIds],
                );
            }
        }
    }

    /**
     * Selects a column written in SQL with its values.
     *
     * @param  Builder<self>  $query
     * @param  string  $column  built from column names, numbers and places for values
     * @param  list<int|string>  $values
     */
    private static function selectBound(Builder $query, string $column, array $values): void
    {
        /**
         * @var literal-string $column
         */
        $query->getQuery()->selectRaw($column, $values);
    }

    /**
     * The condition a loan meets when no message stands for it.
     *
     * @param  list<string>  $coveredIds
     * @return string
     */
    private static function uncoveredConditionOf(array $coveredIds): string
    {
        if ($coveredIds === []) {
            return 'true';
        }

        $placeholders = implode(',', array_fill(0, count($coveredIds), '?'));

        return "id not in ({$placeholders})";
    }

    /**
     * The condition a loan meets when it comes before the target, with its values: a higher priority, or the same one and
     * an earlier record.
     *
     * @param  GoalItem  $target
     * @return array{string, list<int|string>}
     */
    private static function beforeOf(GoalItem $target): array
    {
        $type = RecordReference::to(self::class, $target->record->id)->type;

        if ($target->record->type === $type) {
            $condition = '(priority > ? or (priority = ? and id < ?))';

            return [$condition, [$target->priority, $target->priority, $target->record->id]];
        }

        if ($type < $target->record->type) {
            return ['priority >= ?', [$target->priority]];
        }

        return ['priority > ?', [$target->priority]];
    }

    /**
     * The ids of the loans among the records.
     *
     * @param  list<string>  $records
     * @return list<string>
     */
    private static function loanIdsOf(array $records): array
    {
        $prefix = RecordReference::to(self::class, '')->toText();

        return collect($records)
            ->filter(str_starts_with(?, $prefix))
            ->map(Str::after(?, $prefix))
            ->values()
            ->all();
    }
}
