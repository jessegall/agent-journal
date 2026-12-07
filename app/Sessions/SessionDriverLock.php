<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Bus\AdvisoryLock;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Sessions\Exceptions\SessionDriverBusy;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use PDO;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
        return $this->whenAvailable($sessionId, $work)->getOrThrow(SessionDriverBusy::forSession($sessionId));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return Option<TResult>
     */
    public function whenAvailable(string $sessionId, Closure $work): Option
    {
        if ($this->connection !== null) {
            $this->assertHeld($sessionId);

            return Some::create($work());
        }

        return $this->take($sessionId, $work);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return Option<TResult>
     */
    private function take(string $sessionId, Closure $work): Option
    {
        $config = $this->databases->connection()->getConfig();
        $connection = $this->factory->make($config, 'session-driver-lock');
        $name = "session-driver:{$sessionId}";

        try {
            $held = $connection->scalar(
                'SELECT pg_try_advisory_lock(?, hashtext(?))',
                [AdvisoryLock::SPACE, $name],
            );

            if ($held !== true) {
                return None::create();
            }

            $this->sessionId = $sessionId;
            $this->connection = $connection;
            $this->pdo = $connection->getPdo();

            return Some::create($work());
        } finally {
            $this->sessionId = null;
            $this->connection = null;
            $this->pdo = null;
            $connection->disconnect();
        }
    }

    public function assertHeld(string $sessionId): void
    {
        if ($this->hasDifferentOrIncompleteLock($sessionId)) {
            throw EffectRefused::for('turn handoff', 'the session driver lock is required');
        }

        $this->connection->scalar('SELECT 1');

        if ($this->changedConnection()) {
            throw EffectRefused::for('turn handoff', 'the session driver connection was lost');
        }
    }

    private function changedConnection(): bool
    {
        return $this->connection->getRawPdo() !== $this->pdo;
    }

    /**
     * @phpstan-assert-if-false !=null $this->connection
     * @phpstan-assert-if-false !=null $this->pdo
     */
    private function hasDifferentOrIncompleteLock(string $sessionId): bool
    {
        return $this->sessionId !== $sessionId || $this->connection === null || $this->pdo === null;
    }
}
