<?php

declare(strict_types=1);

namespace App\Assignments\Storage;

use App\Assignments\Contracts\AssignmentTransaction as AssignmentTransactionContract;
use App\Assignments\Exceptions\AssignmentRetryExhausted;
use App\Assignments\Exceptions\AssignmentTransactionRequired;
use App\Bus\Enums\TransactionIsolation;
use App\Bus\TransactionSettings;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * The PostgreSQL repeatable-read transaction behind every assignment command and consistent read.
 */
final readonly class AssignmentTransaction implements AssignmentTransactionContract
{
    public const int ATTEMPTS = 3;

    private const array RETRYABLE_STATES = [
        '40001',
        '40P01',
    ];

    public function __construct(private ConnectionInterface $database, private TransactionSettings $settings) {}

    public function assertOpen(): void
    {
        if ($this->database->transactionLevel() === 0) {
            throw AssignmentTransactionRequired::forIsolation('none');
        }

        $isolation = $this->settings->isolation();

        if ($isolation !== TransactionIsolation::RepeatableRead->value) {
            throw AssignmentTransactionRequired::forIsolation($isolation);
        }
    }

    public function run(Closure $work): mixed
    {
        if ($this->database->transactionLevel() > 0) {
            $this->assertOpen();

            return $work();
        }

        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->database->transaction(function () use ($work): mixed {
                    $this->settings->isolate(TransactionIsolation::RepeatableRead);

                    return $work();
                });
            } catch (QueryException $failure) {
                if (! in_array($failure->getCode(), self::RETRYABLE_STATES, true)) {
                    throw $failure;
                }

                if ($attempt === self::ATTEMPTS) {
                    throw AssignmentRetryExhausted::after(self::ATTEMPTS, $failure);
                }
            }
        }
    }
}
