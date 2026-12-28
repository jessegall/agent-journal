<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\PostgresConnection;
use Override;

/**
 * The connection to the database, which holds every query to the limit on the records it gives back, and says in the
 * statement that begins a transaction what its changes are held against.
 */
final class LimitedConnection extends PostgresConnection
{
    /**
     * What each transaction that begins next is held against, one at most; none for the default of the database.
     *
     * @var list<IsolationLevel>
     */
    private array $nextLevels = [];

    /**
     * Runs the work in a transaction whose changes are held against this; inside another one it is a part of that.
     *
     * @template TReturn
     *
     * @param  IsolationLevel  $level
     * @param  Closure(): TReturn  $work
     * @return TReturn
     */
    public function transactionAgainst(IsolationLevel $level, Closure $work): mixed
    {
        $this->nextLevels = [$level];

        try {
            return $this->transaction($work);
        } finally {
            $this->nextLevels = [];
        }
    }

    /**
     * Begins the transaction, with its level in the same statement when it has one of its own.
     */
    #[Override]
    protected function executeBeginTransactionStatement()
    {
        foreach ($this->nextLevels as $level) {
            $this->getPdo()->exec($level->value);

            $this->nextLevels = [];

            return;
        }

        parent::executeBeginTransactionStatement();
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @param  bool  $useReadPdo
     * @param  array<array-key, mixed>  $fetchUsing
     * @return array<array-key, mixed>
     */
    #[Override]
    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        $records = parent::select($query, $bindings, $useReadPdo, $fetchUsing);

        Container::getInstance()->make(QueryLimit::class)->check($records, $query);

        return $records;
    }
}
