<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\LiveRecord;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The records a list page shows, in their order: its own domain's query, which the page narrows and pages, or one page
 * of another domain's records that domain's API already ran and paged.
 *
 * @template TModel of Model
 */
final readonly class ListQuery
{
    /**
     * @param  Builder<TModel>|LengthAwarePaginator<int, TModel>  $records
     */
    public function __construct(private Builder|LengthAwarePaginator $records) {}

    /**
     * One page of the records: the query narrowed by the page and paged, or the API's page as it is.
     *
     * @param  int  $size
     * @param  callable(Builder<TModel>): void  $filter
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(int $size, callable $filter): LengthAwarePaginator
    {
        if ($this->records instanceof LengthAwarePaginator) {
            return $this->records;
        }

        $query = clone $this->records;

        $filter($query);

        return $query->paginate($size);
    }

    /**
     * How many records the filter leaves; every record of a list that came as one finished page.
     *
     * @param  callable(Builder<TModel>): void  $filter
     * @return int
     */
    public function count(callable $filter): int
    {
        if ($this->records instanceof LengthAwarePaginator) {
            return $this->records->total();
        }

        $query = clone $this->records;

        $filter($query);

        return $query->count();
    }

    /**
     * The event groups that change the records; none for records that name none, and for an API's page.
     *
     * @return list<class-string>
     */
    public function invalidatedBy(): array
    {
        $record = $this->records instanceof Builder ? $this->records->getModel() : null;

        if ($record instanceof LiveRecord) {
            return $record::invalidatedBy();
        }

        return [];
    }

    /**
     * The record with the key; none when the records hold no such record.
     *
     * @param  string  $key
     * @return Option<TModel>
     */
    public function find(string $key): Option
    {
        if ($this->records instanceof LengthAwarePaginator) {
            $record = array_find($this->records->items(), static fn (Model $item): bool => self::hasKey($item, $key));

            return Option::fromValue($record);
        }

        $query = clone $this->records;

        return Option::fromValue($query->find($key));
    }

    /**
     * Whether the record's key is the key given.
     */
    private static function hasKey(Model $record, string $key): bool
    {
        return (string) $record->getKey() === $key;
    }

    /**
     * Whether the records can be searched by words: an API's page took the words itself, and a query's model must
     * find its rows by words.
     */
    public function isSearchable(): bool
    {
        if ($this->records instanceof LengthAwarePaginator) {
            return true;
        }

        return Reflector::of($this->records->getModel()::class)->uses(MatchesWords::class);
    }
}
