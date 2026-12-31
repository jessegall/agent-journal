<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Queue;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Str;

/**
 * Gives a test the line of turns as Redis keeps it, apart from that of every other test.
 */
trait LinesUpTurns
{
    /**
     * The turns queue on Redis, on a line of its own.
     */
    private function redisTurns(): RedisQueue
    {
        $line = 'turns-test-'.Str::lower((string) Str::ulid());

        config([
            'queue.connections.turns' => [
                'driver' => 'redis',
                'connection' => 'default',
                'queue' => $line,
                'retry_after' => 604800,
                'block_for' => null,
            ],
        ]);

        $queues = $this->app->make('queue');

        $this->app->instance(Queue\Factory::class, $queues);

        return $queues->connection('turns');
    }
}
