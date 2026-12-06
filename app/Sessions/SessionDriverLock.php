<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Bus\AdvisoryLock;
use App\Bus\Effects\EffectRefused;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use PDO;

#[Scoped]
final class SessionDriverLock
{
    private string|null $sessionId = null;

    private Connection|null $connection = null;

    private PDO|null $pdo = null;

    public function __construct(
        private readonly DatabaseManager $databases,
        private readonly ConnectionFactory $factory,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(string $sessionId, Closure $work): mixed
    {
        if ($this->connection !== null) {
            $this->assertHeld($sessionId);

            return $work();
        }

        $config = $this->databases->connection()->getConfig();
        $connection = $this->factory->make($config, 'session-driver-lock');
        $name = "session-driver:{$sessionId}";

        try {
            $held = $connection->scalar(
                'SELECT pg_try_advisory_lock(?, hashtext(?))',
                [AdvisoryLock::SPACE, $name],
            );

            if ($held !== true) {
                throw SessionDriverBusy::forSession($sessionId);
            }

            $this->sessionId = $sessionId;
            $this->connection = $connection;
            $this->pdo = $connection->getPdo();

            return $work();
        } finally {
            $this->sessionId = null;
            $this->connection = null;
            $this->pdo = null;
            $connection->disconnect();
        }
    }

    public function assertHeld(string $sessionId): void
    {
        if ($this->sessionId !== $sessionId || $this->connection === null || $this->pdo === null) {
            throw EffectRefused::for('turn handoff', 'the session driver lock is required');
        }

        $this->connection->scalar('SELECT 1');

        if ($this->connection->getRawPdo() !== $this->pdo) {
            throw EffectRefused::for('turn handoff', 'the session driver connection was lost');
        }
    }
}
