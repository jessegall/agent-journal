<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use App\Deprecated\Mcp\Concerns\CountsLoads;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\HandlerQueryGuard;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Reads the model through the journal builder, locking its records for update unless the model overrides lock().
 *
 * @method static JournalBuilder<static> query()
 *
 * @phpstan-require-implements LockingModel
 *
 * @deprecated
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
     * @param  QueryBuilder  $query
     * @return JournalBuilder<static>
     */
    public function newEloquentBuilder($query): JournalBuilder
    {
        app(HandlerQueryGuard::class)->validate($this);

        $builder = new JournalBuilder($query);

        foreach ($this->readLocks as $lock) {
            $builder->locked($lock);
        }

        // @phpstan-ignore return.type (in a final class PHPStan reads static as the class in the declared type only)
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
