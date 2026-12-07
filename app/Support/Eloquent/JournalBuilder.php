<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\IdListPage;
use App\Support\Resolver\Enums\ReadLock;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
     * The lock this query reads its records under, none while it locks nothing.
     *
     * @var Option<ReadLock>
     */
    private Option $readLock;

    /**
     * @param  Closure(JournalBuilder<TModel>): void  $lock
     */
    public function __construct(QueryBuilder $query, private readonly Closure $lock)
    {
        parent::__construct($query);

        $this->readLock = None::create();
    }

    /**
     * The records this query finds, locked until the transaction ends: for update as their model locks them, or in the
     * other mode asked for. The one way a journal read locks.
     *
     * @return $this
     */
    public function locked(ReadLock $mode = ReadLock::Update): static
    {
        $this->readLock = Some::create($mode);

        if ($mode !== ReadLock::Update) {
            return $this->lock($mode->value);
        }

        ($this->lock)($this);

        return $this;
    }

    /**
     * The lock this query reads its records under, none while it locks nothing.
     *
     * @return Option<ReadLock>
     */
    public function readLock(): Option
    {
        return $this->readLock;
    }

    /**
     * The records made from the rows, each remembering the lock it was read under, so that what is read through its
     * relationships is locked the same way.
     *
     * @param  array<int, string>|string  $columns
     * @return array<int, TModel>
     */
    public function getModels($columns = ['*']): array
    {
        $models = parent::getModels($columns);

        foreach ($this->readLock as $lock) {
            array_walk($models, static fn (Model $model) => self::rememberLock($model, $lock));
        }

        return $models;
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

    private static function rememberLock(Model $model, ReadLock $lock): void
    {
        if (self::isLockingModel($model)) {
            $model->rememberReadLock($lock);
        }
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

    /** @phpstan-assert-if-true LockingModel $model */
    private static function isLockingModel(Model $model): bool
    {
        return $model instanceof LockingModel;
    }
}
