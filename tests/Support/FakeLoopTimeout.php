<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Processes\Contracts\LoopTimeout;

/**
 * Keeps whether it is armed and how often it was armed, and never ends the process.
 */
final class FakeLoopTimeout implements LoopTimeout
{
    public int $armings = 0;

    public bool $isArmed = false;

    public function arm(int $seconds): void
    {
        $this->armings++;
        $this->isArmed = true;
    }

    public function disarm(): void
    {
        $this->isArmed = false;
    }
}
