<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Bus\Transaction;
use App\Bus\Values\TransactionOptions;
use App\Sessions\Contracts\StartTransaction;
use Closure;

/**
 * A plain database transaction, used while no other domain supplies a start transaction.
 */
final readonly class DatabaseStartTransaction implements StartTransaction
{
    public function __construct(private Transaction $transaction) {}

    public function run(Closure $work): mixed
    {
        return $this->transaction->run($work, TransactionOptions::plain());
    }

    public function runForSession(string $sessionId, Closure $work): mixed
    {
        return $this->run($work);
    }
}
