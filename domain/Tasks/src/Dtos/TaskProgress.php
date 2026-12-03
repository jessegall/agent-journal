<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How far a set of tasks has got: how many are done, started, blocked, and how many there are.
 */
final class TaskProgress extends Dto
{
    public function __construct(
        public readonly int $done,
        public readonly int $started,
        public readonly int $blocked,
        public readonly int $total,
        public readonly int $cancelled = 0,
    ) {}

    public static function none(): self
    {
        return new self(done: 0, started: 0, blocked: 0, total: 0);
    }

    public function plus(self $other): self
    {
        return new self(
            $this->done + $other->done,
            $this->started + $other->started,
            $this->blocked + $other->blocked,
            $this->total + $other->total,
            $this->cancelled + $other->cancelled,
        );
    }

    /**
     * How many tasks still need work: neither finished nor cancelled.
     */
    public function unfinished(): int
    {
        return $this->total - $this->done - $this->cancelled;
    }

    public function isComplete(): bool
    {
        return $this->done === $this->total;
    }
}
