<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Support\IdListPage;
use App\Support\Resolver\Enums\ReadLock;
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
     * The records this query finds, locked until the transaction ends: for update as their model locks them, or in the
     * other mode asked for. The one way a journal read locks.
     *
     * @return $this
     */
    public function locked(ReadLock $mode = ReadLock::Update): static
    {
        if ($mode !== ReadLock::Update) {
            return $this->lock($mode->value);
        }

        ($this->lock)($this);

        return $this;
    }

    /**
     * How many records this query finds. A count reads no record to lock, and a database refuses a lock on it, so a
     * count of a locked query counts without the lock.
     */
    public function count(string $columns = '*'): int
    {
        return $this->unlockedBase()->count($columns);
    }

    /**
     * The highest value of the column among the records this query finds, counted without a lock as count() is.
     */
    public function max(string $column): mixed
    {
        return $this->unlockedBase()->max($column);
    }

    /**
     * The lowest value of the column among the records this query finds, counted without a lock as count() is.
     */
    public function min(string $column): mixed
    {
        return $this->unlockedBase()->min($column);
    }

    /**
     * The sum of the column over the records this query finds, counted without a lock as count() is.
     */
    public function sum(string $column): mixed
    {
        return $this->unlockedBase()->sum($column);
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
     * The records of an id-ordered page: those after its last id, one more than its limit so the page knows whether
     * more follow.
     *
     * @return $this
     */
    public function onIdPage(IdListPage $page): static
    {
        if ($page->afterId !== null) {
            $this->where($this->model->getQualifiedKeyName(), '>', $page->afterId);
        }

        return $this->limit($page->limit + 1);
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

    /**
     * The query with its scopes applied and without its lock, for a read that counts instead of reading records.
     */
    private function unlockedBase(): QueryBuilder
    {
        $base = clone $this->toBase();
        $base->lock = null;

        return $base;
    }
}
