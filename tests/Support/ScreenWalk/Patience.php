<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * How long the user goes on waiting: a number of seconds after this wait last saw something happen for the first time.
 */
final class Patience
{
    /**
     * @var array<string, true>
     */
    private array $happened = [];

    private float $until;

    public function __construct(private readonly float $seconds)
    {
        $this->until = microtime(true) + $seconds;
    }

    /**
     * Starts the wait anew for each happening seen for the first time; one that repeats changes nothing.
     *
     * @param  list<string>  $happenings
     */
    public function notice(array $happenings): void
    {
        foreach ($happenings as $happening) {
            if (! isset($this->happened[$happening])) {
                $this->happened[$happening] = true;
                $this->until = microtime(true) + $this->seconds;
            }
        }
    }

    /**
     * Whether the seconds passed with nothing new.
     */
    public function isSpent(): bool
    {
        return microtime(true) >= $this->until;
    }
}
