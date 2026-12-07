<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Exceptions\DockerDeadlineSpent;
use App\Support\Time\Contracts\MonotonicClock;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class DockerRequestDeadline
{
    private const int NANOSECONDS_PER_SECOND = 1_000_000_000;

    private int|null $endsAt = null;

    public function __construct(
        private readonly MonotonicClock $clock,
        #[Config('journal.agents.dispatcher.start_limit_seconds')]
        private readonly int $startSeconds,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function duringDispatch(Closure $work): mixed
    {
        $previous = $this->endsAt;
        $this->endsAt = $previous ?? $this->clock->nanoseconds() + $this->startSeconds * self::NANOSECONDS_PER_SECOND;

        try {
            return $work();
        } finally {
            $this->endsAt = $previous;
        }
    }

    public function limit(int $seconds): float
    {
        if ($this->endsAt === null) {
            return $seconds;
        }

        $remaining = ($this->endsAt - $this->clock->nanoseconds()) / self::NANOSECONDS_PER_SECOND;

        if (self::isSpent($remaining)) {
            throw DockerDeadlineSpent::forDispatch();
        }

        return min($seconds, $remaining);
    }

    private static function isSpent(float $remaining): bool
    {
        return $remaining <= 0;
    }
}
