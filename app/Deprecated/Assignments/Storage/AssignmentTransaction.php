<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Storage;

use App\Deprecated\Assignments\Contracts\AssignmentTransaction as AssignmentTransactionContract;
use App\Deprecated\Assignments\Exceptions\AssignmentRetryExhausted;
use App\Deprecated\Assignments\Exceptions\AssignmentTransactionRequired;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Enums\TransactionIsolation;
use App\Deprecated\Bus\Transaction;
use Closure;
use Illuminate\Database\QueryException;

/**
 * The PostgreSQL repeatable-read transaction behind every assignment command and consistent read.
 *
 * @deprecated
 */
final readonly class AssignmentTransaction implements AssignmentTransactionContract
{
    public const int ATTEMPTS = 3;

    private const array RETRYABLE_STATES = [
        '40001',
        '40P01',
    ];

    public function __construct(private Transaction $transaction) {}

    public function assertOpen(): void
    {
        if (! $this->transaction->isOpen()) {
            throw AssignmentTransactionRequired::forIsolation('none');
        }

        $isolation = $this->transaction->isolation();

        if ($isolation !== TransactionIsolation::RepeatableRead->value) {
            throw AssignmentTransactionRequired::forIsolation($isolation);
        }
    }

    public function run(Closure $work): mixed
    {
        if ($this->transaction->isOpen()) {
            $this->assertOpen();

            return $work();
        }

        return $this->runWithRetries($work);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function runWithRetries(Closure $work): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->transaction->run(
                    $work,
                    TransactionSetup::isolated(TransactionIsolation::RepeatableRead),
                );
            } catch (QueryException $failure) {
                if (! $this->isRetryable($failure)) {
                    throw $failure;
                }

                if ($attempt === self::ATTEMPTS) {
                    throw AssignmentRetryExhausted::after(self::ATTEMPTS, $failure);
                }
            }
        }
    }

    private function isRetryable(QueryException $failure): bool
    {
        return in_array($failure->getCode(), self::RETRYABLE_STATES, true);
    }
}
