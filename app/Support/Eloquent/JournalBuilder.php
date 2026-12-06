<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpOption\Option;

/**
 * The query of a journal model: Laravel's own builder, which locks its records as its model locks them and gives the
 * first record it finds as an Option.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class JournalBuilder extends Builder
{
    /**
     * @param  Closure(JournalBuilder<TModel>): void  $lock
     */
    public function __construct(QueryBuilder $query, private readonly Closure $lock)
    {
        parent::__construct($query);
    }

    /**
     * The records this query finds, locked as their model locks them until the transaction ends: the one way a journal
     * read locks.
     *
     * @return $this
     */
    public function locked(): static
    {
        ($this->lock)($this);

        return $this;
    }

    /**
     * Only the keys of the records, as a subquery another query matches its column against.
     *
     * @return $this
     */
    public function keys(): static
    {
        $key = $this->model->getQualifiedKeyName();

        return $this->select($key);
    }

    /**
     * The first record the query finds, or none.
     *
     * @return Option<TModel>
     */
    public function option(): Option
    {
        return Option::fromValue($this->first());
    }
}
