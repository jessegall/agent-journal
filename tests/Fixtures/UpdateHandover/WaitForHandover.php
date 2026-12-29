<?php

declare(strict_types=1);

namespace Tests\Fixtures\UpdateHandover;

use Illuminate\Contracts\Redis\Factory;
use Redis;
use RuntimeException;

/** Keeps one real turn worker busy until the isolated update trial releases it. */
final readonly class WaitForHandover
{
    public function __construct(private string $mode) {}

    /** Signals that the worker started and that it reached the end of the same job. */
    public function handle(Factory $redis): void
    {
        $client = $redis->connection()->client();
        $key = 'development-probe:'.$this->mode;

        $client->setOption(Redis::OPT_READ_TIMEOUT, 610.0);
        $client->rawCommand('RPUSH', $key.':started', 'started');
        $answer = $client->rawCommand('BLPOP', $key.':release', 600);

        if (! is_array($answer)) {
            throw new RuntimeException('The update trial did not release its turn.');
        }

        $client->rawCommand('RPUSH', $key.':finished', 'finished');
    }
}
