<?php

declare(strict_types=1);

namespace App\Engine\Records\Concerns;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query;

/**
 * For a model whose rows name a record by its type and id, which no foreign key follows.
 *
 * @phpstan-require-extends RootModel
 */
trait NamesRecords
{

    // ----------[ Getters ]----------

    /**
     * What each pair of columns starts with that names a record, such as source for source_type and source_id.
     *
     * @return non-empty-list<string>
     */
    abstract public static function recordEnds(): array;

    /**
     * The types of the records the rows name at the end.
     *
     * @param  string  $end
     * @return list<string>
     */
    public static function typesNamedAt(string $end): array
    {
        return self::query()->distinct()->textsOf("{$end}_type");
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the rows to those that name a record of the type at the end that no longer stands in its table.
     *
     * @param  Builder<self>  $query
     * @param  string  $end
     * @param  string  $type
     * @param  Model  $named  one of the records of the type, for the table they stand in
     */
    #[Scope]
    protected function namingGone(Builder $query, string $end, string $type, Model $named): void
    {
        $query->where("{$end}_type", $type)->whereNotExists(
            fn (Query\Builder $records): Query\Builder => $records->from($named->getTable(), 'named')
                ->whereColumn('named.id', $this->qualifyColumn("{$end}_id")),
        );
    }
}
