<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\Contracts\PipelineRunner;
use App\Bus\Dtos\TransactionSetup;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Effects\Exceptions\RolledBackConflict;
use App\Bus\Effects\Exceptions\TransactionOutcomeFailed;
use App\Bus\Enums\EffectOutcome;
use App\Bus\EventUnitLifecycle;
use App\Bus\PhysicalAttempt;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\TransactionCommitting;
use Illuminate\Database\QueryException;
use RuntimeException;
use Tests\Fixtures\Effects\AcquireEffect;
use Tests\Fixtures\Effects\EffectHistory;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(PhysicalAttempt::class)]
final class PhysicalAttemptTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_a_real_rollback_releases_after_the_connection_leaves_its_transaction(): void
    {
        $history = new EffectHistory();
        $work = fn () => $this->failStatement($history, '22012');

        $this->assertThrows(fn () => $this->transact($work), QueryException::class);
        $this->assertSame(['acquire:0', 'release:0'], $history->events);
        $this->assertSame(0, $this->connection()->transactionLevel());
    }

    public function test_a_server_reported_statement_deadlock_is_a_retryable_rollback(): void
    {
        $history = new EffectHistory();
        $work = fn () => $this->failStatement($history, '40P01');

        $this->assertThrows(fn () => $this->transact($work), RolledBackConflict::class);
        $this->assertSame(['acquire:0', 'release:0'], $history->events);
    }

    public function test_a_key_another_transaction_took_first_is_a_retryable_rollback(): void
    {
        $history = new EffectHistory();
        $work = fn () => $this->failStatement($history, '23505');

        $this->assertThrows(fn () => $this->transact($work), RolledBackConflict::class);
        $this->assertSame(['acquire:0', 'release:0'], $history->events);
    }

    public function test_a_server_rejection_during_commit_releases_instead_of_finalizing(): void
    {
        $history = new EffectHistory();

        $this->assertThrows(
            fn () => $this->transact(fn () => $this->failOnCommit($history)),
            RolledBackConflict::class,
        );
        $this->assertSame(['acquire:0', 'release:0'], $history->events);
    }

    public function test_an_after_commit_fault_finalizes_the_effect_and_reports_commit(): void
    {
        $history = new EffectHistory();

        try {
            $work = fn () => $this->failAfterCommit($history);
            $this->transact($work);
            $this->fail('The callback failure did not escape.');
        } catch (TransactionOutcomeFailed $failure) {
            $this->assertSame(EffectOutcome::Committed, $failure->outcome);
        }

        $this->assertSame(['acquire:0', 'commit:0'], $history->events);
    }

    public function test_a_lost_connection_at_commit_does_not_send_a_signal_to_the_generator(): void
    {
        $history = new EffectHistory();
        $databases = $this->app->make(DatabaseManager::class);
        $connection = $this->connection();
        $pid = $connection->scalar('SELECT pg_backend_pid()');
        $other = $databases->connectUsing('commit_observer', $connection->getConfig());
        $connection->getEventDispatcher()?->listen(
            TransactionCommitting::class,
            fn (TransactionCommitting $event) => $this->disconnectAtCommit($connection, $event, $other, $pid),
        );

        try {
            $this->transact(fn () => $this->acquire($history));
            $this->fail('The connection survived commit.');
        } catch (TransactionOutcomeFailed $failure) {
            $this->assertSame(EffectOutcome::Unknown, $failure->outcome);
        } finally {
            $databases->purge('commit_observer');
        }

        $this->assertSame(['acquire:0'], $history->events);
    }

    public function test_a_savepoint_cannot_acquire_a_generator_effect(): void
    {
        $history = new EffectHistory();
        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $work = fn () => $this->acquire($history);
            $this->assertThrows(fn () => $this->transact($work), EffectRefused::class);
        } finally {
            $connection->rollBack();
        }

        $this->assertSame([], $history->events);
    }

    private function connection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection();
    }

    private function disconnectAtCommit(
        Connection $connection,
        TransactionCommitting $event,
        ConnectionInterface $other,
        int $pid,
    ): void {
        if ($event->connection === $connection) {
            $other->scalar('SELECT pg_terminate_backend(?, 5000)', [$pid]);
        }
    }

    /** @param Closure(): void $work */
    private function transact(Closure $work): void
    {
        $lifecycle = $this->app->make(EventUnitLifecycle::class);
        $connection = $this->connection();
        $options = TransactionSetup::plain();
        $lifecycle->run($connection, 'test', $work, $options);
    }

    private function acquire(EffectHistory $history): void
    {
        $this->app->make(PipelineRunner::class)->runSteps([AcquireEffect::class], $history, EffectHistory::class);
    }

    private function failStatement(EffectHistory $history, string $code): void
    {
        $this->acquire($history);
        $this->connection()->statement("DO $$ BEGIN RAISE EXCEPTION USING ERRCODE = '{$code}'; END $$");
    }

    private function failAfterCommit(EffectHistory $history): void
    {
        $this->acquire($history);
        $this->connection()->afterCommit(self::callbackFailure(...));
    }

    private static function callbackFailure(): never
    {
        throw new RuntimeException('callback');
    }

    private function failOnCommit(EffectHistory $history): void
    {
        $this->acquire($history);
        $connection = $this->connection();
        $connection->statement('CREATE TEMPORARY TABLE effect_commit_test (id int) ON COMMIT DROP');
        $connection->statement(<<<'SQL'
            CREATE FUNCTION pg_temp.reject_effect_commit() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION USING ERRCODE = '40001';
            END;
            $$
            SQL);
        $connection->statement(<<<'SQL'
            CREATE CONSTRAINT TRIGGER reject_effect_commit AFTER INSERT ON effect_commit_test
            DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION pg_temp.reject_effect_commit()
            SQL);
        $connection->statement('INSERT INTO effect_commit_test VALUES (1)');
    }
}
