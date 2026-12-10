<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Engine;

use App\Deprecated\States\Engine\Engine\AdvisoryEngineLock;
use App\Deprecated\States\Engine\Engine\EngineConfiguration;
use App\Deprecated\States\Engine\Exceptions\EngineConnectionLost;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * One engine process owns the installation: a rival session waits while the lock is held and gets it once it is
 * released, and a terminated engine session loses the lock and never reconnects.
 */
#[TestsMachinery(AdvisoryEngineLock::class)]
final class AdvisoryEngineLockTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    private const string RIVAL = 'engine_rival';

    private DatabaseManager $databases;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databases = $this->app->make(DatabaseManager::class);
        $config = $this->app->make('config');
        $config->set('database.connections.engine.database', $this->databases->connection()->getDatabaseName());
        $config->set('database.connections.'.self::RIVAL, $config->array('database.connections.engine'));
    }

    protected function tearDown(): void
    {
        $this->databases->purge(self::RIVAL);
        $this->databases->purge('engine');

        parent::tearDown();
    }

    public function test_a_rival_session_cannot_take_the_lock_until_the_owner_releases_it(): void
    {
        $lock = $this->app->make(AdvisoryEngineLock::class);

        $lock->hold(function () use ($lock): void {
            $this->assertTrue($lock->isHeld());
            $this->assertFalse($this->doesRivalTakeTheLock());
        });

        $this->assertFalse($lock->isHeld());
        $this->assertTrue($this->doesRivalTakeTheLock());
    }

    public function test_a_terminated_engine_session_loses_the_lock_and_never_reconnects(): void
    {
        $lock = $this->app->make(AdvisoryEngineLock::class);
        $engine = $this->databases->connection('engine');
        $this->expectException(EngineConnectionLost::class);

        $lock->hold(function () use ($lock, $engine): void {
            $enginePid = (int) $engine->scalar('select pg_backend_pid()');
            $this->rival()->statement('select pg_terminate_backend(?)', [$enginePid]);

            $this->assertFalse($lock->isHeld());
            $this->assertTrue($this->doesRivalTakeTheLock());
            $engine->scalar('select 1');
        });
    }

    private function doesRivalTakeTheLock(): bool
    {
        return (bool) $this->rival()->scalar(
            'select pg_try_advisory_lock(?)',
            [$this->app->make(EngineConfiguration::class)->lockKey],
        );
    }

    /**
     * A second session, as a rival engine process would hold; it keeps any lock it takes until the test ends.
     */
    private function rival(): Connection
    {
        return $this->databases->connection(self::RIVAL);
    }
}
