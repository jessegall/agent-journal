<?php

declare(strict_types=1);

namespace App\Bus;

use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Connection;

#[Scoped]
final class CurrentPhysicalAttempt
{
    private PhysicalAttempt|null $attempt = null;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(PhysicalAttempt $attempt, Closure $work): mixed
    {
        $previous = $this->attempt;
        $this->attempt = $attempt;

        try {
            return $work();
        } finally {
            $this->attempt = $previous;
        }
    }

    public function recordBegin(Connection $connection): void
    {
        if ($this->belongsToConnection($connection)) {
            $this->attempt->open();
        }
    }

    public function recordCommit(Connection $connection): void
    {
        $this->attempt?->observeCommit($connection);
    }

    public function recordRollback(Connection $connection): void
    {
        $this->attempt?->observeRollback($connection);
    }

    private function belongsToConnection(\Illuminate\Database\Connection $connection): bool
    {
        return $this->attempt?->connection === $connection;
    }
}
