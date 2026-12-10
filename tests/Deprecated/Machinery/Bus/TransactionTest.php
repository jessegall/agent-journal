<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Enums\TransactionIsolation;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Support\StackOperationDeadline;
use Illuminate\Database\ConnectionInterface;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A transaction runs with the options it is opened with, and they end with it.
 */
#[TestsMachinery(Transaction::class)]
final class TransactionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    public function test_a_transaction_runs_in_its_isolation_and_limits_and_they_end_with_it(): void
    {
        $transaction = $this->app->make(Transaction::class);
        $database = $this->app->make(ConnectionInterface::class);
        $options = TransactionSetup::within(new StackOperationDeadline(2000), TransactionIsolation::RepeatableRead);

        $inside = $transaction->run(fn (): array => [
            $transaction->isolation(),
            $transaction->hasLimits(),
            $database->scalar("SELECT current_setting('lock_timeout')"),
            $database->scalar("SELECT current_setting('statement_timeout')"),
        ], $options);

        $this->assertSame([TransactionIsolation::RepeatableRead->value, true, '1600ms', '2s'], $inside);
        $this->assertFalse($transaction->hasLimits());
    }

    public function test_a_transaction_for_reading_is_read_only(): void
    {
        $database = $this->app->make(ConnectionInterface::class);
        $readOnly = $this->app->make(Transaction::class)->run(
            fn (): string => (string) $database->scalar("SELECT current_setting('transaction_read_only')"),
            TransactionSetup::forReading(),
        );

        $this->assertSame('on', $readOnly);
    }
}
