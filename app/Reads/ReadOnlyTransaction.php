<?php

declare(strict_types=1);

namespace App\Reads;

use App\Bus\TransactionSettings;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Runs a read inside a database transaction that refuses every write, so an insert, update or delete fails at the
 * database whatever path it takes.
 */
final readonly class ReadOnlyTransaction
{
    public function __construct(private ConnectionInterface $database, private TransactionSettings $settings) {}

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
        if ($this->database->transactionLevel() > 0) {
            return $read();
        }

        $this->database->beginTransaction();

        try {
            $this->settings->isolateForReading();
            $answer = $read();
            $this->database->commit();

            return $answer;
        } catch (Throwable $failure) {
            $this->database->rollBack();

            throw $failure;
        }
    }
}
