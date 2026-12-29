<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Contracts\Redis\Factory;
use Override;

/**
 * A Redis that keeps only the numbers counted up in it, by their name.
 */
final class CountedRedis implements Factory
{
    /**
     * @var array<string, int>
     */
    public array $counts = [];

    /**
     * @param  string|null  $name
     * @return $this
     */
    #[Override]
    public function connection($name = null): self
    {
        return $this;
    }

    /**
     * Runs the work of one round with this Redis.
     *
     * @param  Closure(self): void  $work
     */
    public function pipeline(Closure $work): void
    {
        $work($this);
    }

    /**
     * Counts a number up.
     */
    public function hincrby(string $key, string $name, int $count): void
    {
        $this->counts[$name] = ($this->counts[$name] ?? 0) + $count;
    }
}
