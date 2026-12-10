<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Engine;

use App\Deprecated\Models\Support\ConnectionControl;
use App\Deprecated\States\Engine\Exceptions\EngineConnectionLost;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use App\Deprecated\States\Engine\Engine\EngineConfiguration;

/**
 * The engine lock as a PostgreSQL session advisory lock on the engine's own connection, which never reconnects. The
 * raw SQL here touches no table: it is lock coordination, the one documented exception to query-builder-only access.
 *
 * @deprecated
 */
final class AdvisoryEngineLock
{
    private int|null $ownerBackendId = null;

    public function __construct(
        private readonly DatabaseManager $databases,
        private readonly EngineConfiguration $settings,
    ) {}

    /**
     * Runs the work holding the engine's lock, and lets it go when the work ends, also when it throws.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function hold(Closure $work): mixed
    {
        $this->acquire();

        try {
            return $work();
        } finally {
            $this->release();
        }
    }

    private function acquire(): void
    {
        $connection = $this->connection();
        ConnectionControl::takeAdvisoryLock($connection, $this->settings->lockKey);
        $this->ownerBackendId = ConnectionControl::backendId($connection);
    }

    public function isHeld(): bool
    {
        if ($this->ownerBackendId === null) {
            return false;
        }

        try {
            $connection = $this->connection();
            $lockKey = $this->settings->lockKey;

            return ConnectionControl::holdsAdvisoryLock($connection, $this->ownerBackendId, $lockKey);
        } catch (EngineConnectionLost) {
            // A lost session has lost its lock with it; the next query on the connection fails the same way.
            $this->ownerBackendId = null;

            return false;
        }
    }

    private function release(): void
    {
        if ($this->ownerBackendId === null) {
            return;
        }

        ConnectionControl::releaseAdvisoryLock($this->connection(), $this->settings->lockKey);
        $this->ownerBackendId = null;
    }

    /**
     * The engine connection, with its reconnector replaced so a lost session ends the engine instead of reconnecting.
     */
    private function connection(): Connection
    {
        $connection = $this->databases->connection($this->settings->connection);
        $connection->setReconnector(EngineConnectionLost::throwing()->onConnection($this->settings->connection));

        return $connection;
    }
}
