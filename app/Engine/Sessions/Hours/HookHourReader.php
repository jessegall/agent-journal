<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Reads what the hooks of each sort took in a stretch of hours.
 */
final readonly class HookHourReader
{
    /**
     * The columns that hold no number to add up.
     */
    private const array TEXT_COLUMNS = ['id', 'hour', 'driver', 'hook_type', 'tool_type'];

    /**
     * The column of which the largest counts.
     */
    private const string LARGEST = 'replied_max_ms';

    public function __construct(private ConnectionInterface $database) {}

    /**
     * The sums per driver, hook and sort of tool of the hours from the first up to the last, the most waited for first.
     *
     * @param  CarbonImmutable  $from
     * @param  CarbonImmutable  $until
     * @return list<HookHourSum>
     */
    public function sumsBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        return $this->database->table(HookHourLog::TABLE)
            ->where('hour', '>=', $from)
            ->where('hour', '<', $until)
            ->get()
            ->groupBy(static fn (stdClass $record): string => "{$record->driver}|{$record->hook_type}|{$record->tool_type}")
            ->map($this->sumOf(...))
            ->sortByDesc(static fn (HookHourSum $sum): int => $sum->valueOf('replied_ms'))
            ->values()
            ->all();
    }

    /**
     * The rows of one sort added up.
     *
     * @param  Collection<int, stdClass>  $records
     * @return HookHourSum
     */
    private function sumOf(Collection $records): HookHourSum
    {
        $first = $records->firstOrFail();
        $values = [];

        foreach (array_diff(array_keys((array) $first), self::TEXT_COLUMNS) as $column) {
            $values[$column] = (int) $records->sum($column);
        }

        $values[self::LARGEST] = (int) $records->max(self::LARGEST);

        return new HookHourSum($first->driver, $first->hook_type, $first->tool_type, $values);
    }
}
