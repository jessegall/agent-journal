<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\Enums\TransactionIsolation;
use App\Bus\TransactionSettings;
use App\Support\StackOperationDeadline;
use Illuminate\Support\Facades\DB;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The open transaction's isolation and limits are set and read through one class, and end with the transaction.
 */
#[TestsMachinery(TransactionSettings::class)]
final class TransactionSettingsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [];

    public function test_a_transaction_takes_the_isolation_and_the_limits_it_is_given(): void
    {
        $settings = $this->app->make(TransactionSettings::class);

        $inside = DB::transaction(function () use ($settings): array {
            $settings->isolate(TransactionIsolation::RepeatableRead);
            $settings->limit(new StackOperationDeadline(2000));

            return [
                $settings->isolation(),
                $settings->hasLimits(),
                DB::scalar("SELECT current_setting('lock_timeout')"),
                DB::scalar("SELECT current_setting('statement_timeout')"),
            ];
        });

        $this->assertSame([TransactionIsolation::RepeatableRead->value, true, '1600ms', '2s'], $inside);
        $this->assertFalse($settings->hasLimits());
    }

    public function test_a_read_only_transaction_refuses_a_write(): void
    {
        $settings = $this->app->make(TransactionSettings::class);

        $readOnly = DB::transaction(function () use ($settings): string {
            $settings->isolateForReading();

            return (string) DB::scalar("SELECT current_setting('transaction_read_only')");
        });

        $this->assertSame('on', $readOnly);
    }
}
