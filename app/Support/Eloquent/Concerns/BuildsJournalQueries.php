<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Mcp\Concerns\CountsLoads;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HandlerQueryGuard;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Enums\ReadLock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Reads the model through the journal builder, locking its records for update unless the model overrides lock().
 *
 * @method static JournalBuilder<static> query()
 *
 * @phpstan-require-implements LockingModel
 */
trait BuildsJournalQueries
{
    use CountsLoads;

    /**
     * The locks this record was read under: one, or none for a record read without a lock.
     *
     * @var list<ReadLock>
     */
    private array $readLocks = [];

    /**
     * A query whose records are locked until the transaction ends.
     *
     * @return JournalBuilder<static>
     */
    public static function locked(): JournalBuilder
    {
        // @phpstan-ignore return.type (in a final class PHPStan reads static as the class in the declared type only)
        return static::query()->locked();
    }

    /**
     * How a read of this model locks its records: for update, unless the model needs another lock.
     *
     * @param  JournalBuilder<static>  $query
     */
    public function lock(JournalBuilder $query): void
    {
        $query->lockForUpdate();
    }

    /**
     * @param  QueryBuilder  $query
     * @return JournalBuilder<static>
     */
    public function newEloquentBuilder($query): JournalBuilder
    {
        app(HandlerQueryGuard::class)->check($this);

        $builder = new JournalBuilder($query, $this->lock(...));

        foreach ($this->readLocks as $lock) {
            $builder->locked($lock);
        }

        return $builder;
    }

    public function rememberReadLock(ReadLock $lock): void
    {
        $this->readLocks = [$lock];
    }

    /**
     * The model a relationship reads, reading under the lock this record was read under.
     *
     * @template TRelatedModel of Model
     *
     * @param  class-string<TRelatedModel>  $class
     * @return TRelatedModel
     */
    protected function newRelatedInstance($class): Model
    {
        $related = parent::newRelatedInstance($class);

        foreach ($this->readLocks as $lock) {
            if ($this->isLockingModel($related)) {
                $related->rememberReadLock($lock->ofRelated());
            }
        }

        return $related;
    }

    /** @phpstan-assert-if-true LockingModel $related */
    private function isLockingModel(mixed $related): bool
    {
        return $related instanceof LockingModel;
    }
}
