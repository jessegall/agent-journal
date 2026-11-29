<?php

declare(strict_types=1);

namespace App\Search;

use App\Bus\TransactionSettings;
use App\Exceptions\StatementTimedOut;
use App\Processes\Contracts\StatementDeadlines as StatementDeadlinesContract;
use Closure;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;

/**
 * Runs a search source's storage statements under a deadline the database itself enforces, so a slow statement is
 * cancelled instead of holding the request. On PostgreSQL it sets statement_timeout for the statements inside.
 */
final readonly class StatementDeadlines implements StatementDeadlinesContract
{
    private const string CANCELLED = '57014';

    public function __construct(private DatabaseManager $connections, private TransactionSettings $settings) {}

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

        if ($connection->getDriverName() !== 'pgsql') {
            return $statements();
        }

        try {
            return $connection->transaction(function () use ($milliseconds, $statements): mixed {
                $this->settings->limitStatements(max(1, $milliseconds));

                return $statements();
            });
        } catch (QueryException $failure) {
            if ($failure->getCode() !== self::CANCELLED) {
                throw $failure;
            }

            throw StatementTimedOut::after($milliseconds, $failure);
        }
    }
}
