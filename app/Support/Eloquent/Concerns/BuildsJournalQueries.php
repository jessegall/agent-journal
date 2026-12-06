<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Mcp\Concerns\CountsLoads;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\JournalBuilder;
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
        return new JournalBuilder($query, $this->lock(...));
    }
}
