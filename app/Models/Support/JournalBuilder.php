<?php

declare(strict_types=1);

namespace App\Models\Support;

use App\Models\Support\Concerns\BuildsSqlExpressions;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Enums\ChildChange;
use App\Support\IdListPage;
use App\Support\Resolver\Enums\ReadLock;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    use BuildsSqlExpressions;

    /**
     * The methods of Eloquent's model that write the one row of a model being saved or deleted.
     */
    private const array MODEL_WRITES = [
        'performInsert',
        'insertAndSetId',
        'performUpdate',
        'performDeleteOnModel',
    ];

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
     * The records that reach the record with this id through the relation: the key itself for a belongsTo, a related
     * record with that key for any other relation.
     *
     * @return $this
     */
    public function whereRelatedKey(string $relation, string $id): static
    {
        $related = $this->model->{$relation}();

        if ($related instanceof BelongsTo) {
            return $this->where($related->getQualifiedForeignKeyName(), strtolower($id));
        }

        return $this->whereHas($relation, static fn (Builder $records) => $records->whereKey(strtolower($id)));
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

    // ----------[ Writes ]----------

    /**
     * @param  array<int|string, mixed>  $values
     */
    public function insert(array $values): bool
    {
        $this->assertWrittenByParent(ChildChange::Create);

        return $this->toBase()->insert($values);
    }

    /**
     * @param  array<int|string, mixed>  $values
     */
    public function insertOrIgnore(array $values): int
    {
        $this->assertWrittenByParent(ChildChange::Create);

        return $this->toBase()->insertOrIgnore($values);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  string|null  $sequence
     */
    public function insertGetId(array $values, $sequence = null): int|string
    {
        $this->assertWrittenByParent(ChildChange::Create);

        return $this->toBase()->insertGetId($values, $sequence);
    }

    /**
     * @param  list<string>  $columns
     * @param  mixed  $query
     */
    public function insertUsing(array $columns, $query): int
    {
        $this->assertWrittenByParent(ChildChange::Create);

        return $this->toBase()->insertUsing($columns, $query);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @param  array<int, string>|string  $uniqueBy
     * @param  array<int|string, mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): int
    {
        $this->assertWrittenByParent(ChildChange::Create);

        return parent::upsert($values, $uniqueBy, $update);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): int
    {
        $this->assertWrittenByParent(ChildChange::Update);

        return parent::update($values);
    }

    /**
     * @param  string  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): int
    {
        $this->assertWrittenByParent(ChildChange::Update);

        return parent::increment($column, $amount, $extra);
    }

    /**
     * @param  string  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): int
    {
        $this->assertWrittenByParent(ChildChange::Update);

        return parent::decrement($column, $amount, $extra);
    }

    public function delete(): mixed
    {
        $this->assertWrittenByParent(ChildChange::Delete);

        return parent::delete();
    }

    public function forceDelete(): mixed
    {
        $this->assertWrittenByParent(ChildChange::Delete);

        return parent::forceDelete();
    }

    /**
     * A write on a child's rows is made by its parent; the write a model's own save or delete makes was checked there.
     */
    private function assertWrittenByParent(ChildChange $change): void
    {
        if (! $this->hasJournalModel()) {
            return;
        }

        $isCheckedElsewhere = self::isModelSaveOrDelete() || self::isPruning();

        if ($isCheckedElsewhere) {
            return;
        }

        app(ChildChangeGuard::class)->assertQueryWrittenByParent($this->model, $change);
    }

    /** @phpstan-assert-if-true JournalModel $this->model */
    private function hasJournalModel(): bool
    {
        return $this->model instanceof JournalModel;
    }

    /**
     * Whether Eloquent's own save or delete of one model asked for the write, which the model's save and delete check.
     */
    private static function isModelSaveOrDelete(): bool
    {
        return self::writer()->filter(self::isModelWrite(...))->isDefined();
    }

    /**
     * Whether Laravel's mass pruning asked for the delete: rows past their keeping time belong to no parent's change.
     */
    private static function isPruning(): bool
    {
        return self::writer()->filter(self::isMassPruning(...))->isDefined();
    }

    /**
     * The call that asked the builder for its write: the frame above the write method.
     *
     * @return Option<array{class?: class-string, function: string}>
     */
    private static function writer(): Option
    {
        $frames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);

        return Option::fromArraysValue($frames, 4);
    }

    /**
     * @param  array{class?: class-string, function: string}  $frame
     */
    private static function isModelWrite(array $frame): bool
    {
        return isset($frame['class'])
            && $frame['class'] === Model::class
            && in_array($frame['function'], self::MODEL_WRITES, true);
    }

    /**
     * @param  array{class?: class-string, function: string}  $frame
     */
    private static function isMassPruning(array $frame): bool
    {
        return isset($frame['class'])
            && $frame['function'] === 'pruneAll'
            && in_array(MassPrunable::class, class_uses_recursive($frame['class']), true);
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
