<?php

declare(strict_types=1);

namespace App\Mcp\Support\Reads;

use App\Bus\Dtos\TransactionSetup;
use App\Bus\Transaction;
use Closure;

/**
 * Runs a read inside a database transaction that refuses every write, so an insert, update or delete fails at the
 * database whatever path it takes.
 *
 * @deprecated
 */
final readonly class ReadOnlyTransaction
{
    public function __construct(private Transaction $transaction) {}

    /**
     * The read in one read-only snapshot, every query seeing the same committed rows. Inside a caller's transaction the
     * read keeps that transaction: a transaction cannot turn read-only for one read and writable again.
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    public function run(Closure $read): mixed
    {
        if ($this->transaction->isOpen()) {
            return $read();
        }

        return $this->transaction->run($read, TransactionSetup::forReading());
    }
}
