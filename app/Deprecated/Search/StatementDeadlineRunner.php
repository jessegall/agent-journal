<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Processes\Contracts\StatementDeadlineRunner as StatementDeadlinesContract;
use App\Deprecated\Search\Exceptions\StatementTimedOut;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;

/**
 * Runs a search source's storage statements under a deadline the database itself enforces, so a slow statement is
 * cancelled instead of holding the request. On PostgreSQL it sets statement_timeout for the statements inside.
 *
 * @deprecated
 */
final readonly class StatementDeadlineRunner implements StatementDeadlinesContract
{
    private const string CANCELLED = '57014';

    public function __construct(private DatabaseManager $connections, private Transaction $transaction) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $statements
     * @return TResult
     *
     * @throws StatementTimedOut
     */
    public function within(int $milliseconds, Closure $statements): mixed
    {
        $connection = $this->connections->connection();

        if ($this->hasNoStatementTimeout($connection)) {
            return $statements();
        }

        try {
            return $this->transaction->run($statements, TransactionSetup::statementsWithin($milliseconds));
        } catch (QueryException $failure) {
            if ($failure->getCode() !== self::CANCELLED) {
                throw $failure;
            }

            throw StatementTimedOut::after($milliseconds, $failure);
        }
    }

    private function hasNoStatementTimeout(Connection $connection): bool
    {
        return $connection->getDriverName() !== 'pgsql';
    }
}
