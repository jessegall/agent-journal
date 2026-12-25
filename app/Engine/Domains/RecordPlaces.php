<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query;
use Illuminate\Database\Query\JoinClause;

/**
 * In which place of a list each record stands, by the values it has in some columns.
 */
final readonly class RecordPlaces
{
    private const string TABLE = 'record_places';

    private const string PLACE = 'list_place';

    private const string SIZE = 'list_size';

    private const string VALUE = 'list_value_';

    /**
     * The number the database gives a record within its place.
     */
    private const string ROW = 'laravel_row';

    /**
     * @param  list<literal-string>  $columns
     * @param  list<RecordPlace>  $places
     */
    public function __construct(public array $columns, public array $places) {}

    /**
     * The place of each record the places show, by the id of the record: the first ones of each place in the order of
     * the query.
     *
     * @param  Builder<covariant Model>  $query
     * @return array<string, int>
     */
    public function placesIn(Builder $query): array
    {
        if ($this->places === []) {
            return [];
        }

        $id = $query->qualifyColumn('id');
        $most = max(array_column($this->places, 'size'));

        $numbered = $this->joinTo($query)
            ->select([$id, self::TABLE.'.'.self::PLACE, self::TABLE.'.'.self::SIZE])
            ->groupLimit($most, self::TABLE.'.'.self::PLACE);

        return $numbered->newQuery()
            ->fromSub($numbered, 'numbered')
            ->whereColumn(self::ROW, '<=', self::SIZE)
            ->pluck(self::PLACE, 'id')
            ->map(static fn (int|string $place): int => (int) $place)
            ->all();
    }

    /**
     * The query with the place of each record beside it, without the records that have none.
     *
     * @param  Builder<covariant Model>  $query
     * @return Query\Builder
     */
    private function joinTo(Builder $query): Query\Builder
    {
        $base = $query->toBase();
        $table = $base->raw($this->tableSql());

        $base->addBinding($this->toJson(), 'join');

        return $base->join($table, function (JoinClause $join) use ($query): void {
            foreach ($this->columns as $position => $column) {
                $value = self::TABLE.'.'.self::VALUE.$position;

                $join->on($query->qualifyColumn($column), 'is not distinct from', $value);
            }
        });
    }

    /**
     * The places as a table the database reads from one binding.
     *
     * @return literal-string
     */
    private function tableSql(): string
    {
        $columns = [self::PLACE.' int', self::SIZE.' int'];

        foreach (array_keys($this->columns) as $position) {
            $columns[] = self::VALUE.$position.' text';
        }

        return 'jsonb_to_recordset(?::jsonb) as '.self::TABLE.'('.implode(', ', $columns).')';
    }

    /**
     * The places as rows of JSON, each with its values under the names of the table.
     */
    private function toJson(): string
    {
        $rows = array_map(static function (RecordPlace $place): array {
            $row = [self::PLACE => $place->place, self::SIZE => $place->size];

            foreach ($place->values as $position => $value) {
                $row[self::VALUE.$position] = $value;
            }

            return $row;
        }, $this->places);

        return json_encode($rows, JSON_THROW_ON_ERROR);
    }
}
