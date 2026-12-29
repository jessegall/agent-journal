<?php

declare(strict_types=1);

namespace App\Engine\Overview;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The first lines of a list that can grow without end, as the overview shows it, and a last line that counts the others
 * and names the tool that reads them.
 */
#[ReadsWholeTable('an overview takes the first lines of a list in its order, whatever the records are')]
final readonly class ShortList
{
    /**
     * The most records a list of the overview names, unless the list says another number.
     */
    public const int LIMIT = 20;

    /**
     * The lines of the records of the query, in its order.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  Closure(TModel): string  $lineOf
     * @param  string  $leftOut  the key of the words for the others, with their count
     * @param  int  $limit
     * @return list<string>
     */
    public static function ofQuery(
        Builder $query,
        Closure $lineOf,
        string $leftOut,
        int $limit = self::LIMIT,
    ): array {
        $lines = $query->clone()->limit($limit)->get()->toBase()->map($lineOf)->values()->all();

        return [...$lines, ...self::restOf($query, count($lines), $leftOut, $limit)];
    }

    /**
     * The lines of the records, in their order.
     *
     * @template TRecord
     *
     * @param  Collection<int, covariant TRecord>  $records
     * @param  Closure(TRecord): string  $lineOf
     * @param  string  $leftOut  the key of the words for the others, with their count
     * @param  int  $limit
     * @return list<string>
     */
    public static function ofRecords(
        Collection $records,
        Closure $lineOf,
        string $leftOut,
        int $limit = self::LIMIT,
    ): array {
        $lines = $records->take($limit)->map($lineOf)->values()->all();

        return [...$lines, ...self::othersLine($records->count() - count($lines), $leftOut)];
    }

    /**
     * The line that counts what the query finds beside the records shown; empty when all of them are.
     *
     * @param  Builder<covariant Model>  $query
     * @param  int  $shownCount
     * @param  string  $leftOut
     * @param  int  $limit  the most that were shown
     * @return list<string>
     */
    public static function restOf(
        Builder $query,
        int $shownCount,
        string $leftOut,
        int $limit = self::LIMIT,
    ): array {
        if ($shownCount < $limit) {
            return [];
        }

        return self::othersLine($query->clone()->count() - $shownCount, $leftOut);
    }

    /**
     * The line that counts the others; empty when there are none.
     *
     * @param  int  $count
     * @param  string  $leftOut
     * @return list<string>
     */
    public static function othersLine(int $count, string $leftOut): array
    {
        if ($count <= 0) {
            return [];
        }

        return [trans_choice($leftOut, $count)];
    }
}
