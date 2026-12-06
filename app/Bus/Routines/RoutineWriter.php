<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Dtos\TransactionSetup;
use App\Bus\Transaction;
use Closure;

final readonly class RoutineWriter
{
    public function __construct(private Transaction $transaction) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function write(Closure $work): mixed
    {
        $setup = TransactionSetup::plain();

        return $this->transaction->run($work, $setup);
    }

    public function isOpen(): bool
    {
        return $this->transaction->isOpen();
    }
}
