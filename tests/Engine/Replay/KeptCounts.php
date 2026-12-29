<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Closure;
use Illuminate\Contracts\Redis\Factory;
use Override;
use Tests\Hooks\Counting\WorkCounts;

/**
 * Keeps what a program counted in the place of Redis.
 */
final class KeptCounts implements Factory
{
    /**
     * @var array<string, int>
     */
    public array $counts = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connection($name = null): self
    {
        return $this;
    }

    /**
     * @param  Closure(self): void  $work
     */
    public function pipeline(Closure $work): void
    {
        $work($this);
    }

    public function hincrby(string $key, string $field, int $count): void
    {
        $this->counts[$field] = ($this->counts[$field] ?? 0) + $count;
    }

    /**
     * How much there was of the kind with this name.
     */
    public function of(string $kind, string $name): int
    {
        return $this->counts[$kind.WorkCounts::SEPARATOR.$name] ?? 0;
    }

    public function totalOf(string $kind): int
    {
        return $this->of(WorkCounts::TOTALS, $kind);
    }

    /**
     * What all requests, jobs and commands of this name took together.
     *
     * @return array<string, int>
     */
    public function costsOf(string $name): array
    {
        $start = implode(WorkCounts::SEPARATOR, [WorkCounts::COSTS, $name, '']);
        $costs = [];

        foreach ($this->counts as $field => $count) {
            if (str_starts_with($field, $start)) {
                $costs[substr($field, strlen($start))] = $count;
            }
        }

        return $costs;
    }
}
