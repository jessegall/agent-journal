<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Events\QueryRemembered;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\PostgresConnection;
use Override;

/**
 * The connection to the database, which holds every query to the limit on the records it gives back, sends the same one
 * once for a page or a transaction, and says in the statement that begins a transaction what its changes are held against.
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
            return $this->memory()->during(fn (): mixed => $this->transaction($work));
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
        $memory = $this->memory();

        $memory->noteStatement($query);

        // A locked read, an insert that gives its row back and another way of fetching go to the database each time.
        if (! $useReadPdo || $fetchUsing !== []) {
            return $this->send($query, $bindings, $useReadPdo, $fetchUsing);
        }

        $asked = $this->prepareBindings($bindings);

        foreach ($memory->recall($query, $asked) as $known) {
            $this->event(new QueryRemembered($query));

            return $known;
        }

        $records = $this->send($query, $bindings, $useReadPdo, $fetchUsing);

        $memory->keep($query, $asked, $records);

        return $records;
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @return bool
     */
    #[Override]
    public function statement($query, $bindings = [])
    {
        $this->memory()->noteStatement($query);

        return parent::statement($query, $bindings);
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @return int
     */
    #[Override]
    public function affectingStatement($query, $bindings = [])
    {
        $this->memory()->noteStatement($query);

        return parent::affectingStatement($query, $bindings);
    }

    /**
     * {@inheritDoc}
     *
     * @param  literal-string  $query
     * @return bool
     */
    #[Override]
    public function unprepared($query)
    {
        $this->memory()->forget();

        return parent::unprepared($query);
    }

    /**
     * {@inheritDoc}
     *
     * @param  int  $toLevel
     */
    #[Override]
    protected function performRollBack($toLevel): void
    {
        parent::performRollBack($toLevel);

        $this->memory()->forget();
    }

    /**
     * The records the query gives, held to the limit.
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @param  bool  $useReadPdo
     * @param  array<array-key, mixed>  $fetchUsing
     * @return array<array-key, mixed>
     */
    private function send(string $query, array $bindings, bool $useReadPdo, array $fetchUsing): array
    {
        $records = parent::select($query, $bindings, $useReadPdo, $fetchUsing);

        Container::getInstance()->make(QueryLimit::class)->check($records, $query);

        return $records;
    }

    /**
     * What the page or the transaction that runs now was answered before.
     */
    private function memory(): QueryMemory
    {
        return Container::getInstance()->make(QueryMemory::class);
    }
}
