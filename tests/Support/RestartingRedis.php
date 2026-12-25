<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Redis\Factory;
use Override;
use RedisException;

/**
 * A Redis that refuses every command until it is said to answer, as one that restarts does.
 */
final class RestartingRedis implements Factory
{
    public bool $isAnswering = false;

    /**
     * @param  string|null  $name
     * @return self
     */
    #[Override]
    public function connection($name = null): self
    {
        return $this;
    }

    /**
     * @param  string  $method
     * @return bool
     *
     * @throws RedisException
     */
    public function command(string $method): bool
    {
        if (! $this->isAnswering) {
            throw new RedisException('Connection refused');
        }

        return true;
    }
}
