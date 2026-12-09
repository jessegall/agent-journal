<?php

declare(strict_types=1);

namespace Tests\Fixtures\ThrowOnlyGuards;

use RuntimeException;

/**
 * A gate with two guards named as a requirement, one of them naming its condition first, one named as an assertion and one check that answers.
 */
final class Gate
{
    public bool $isStarted = false;

    public function requireStarted(): void
    {
        if (! $this->isStarted) {
            throw new RuntimeException('not started');
        }
    }

    public function requireStartedNow(): void
    {
        $isStarted = $this->isStarted;

        if (! $isStarted) {
            throw new RuntimeException('not started');
        }
    }

    public function assertStarted(): void
    {
        if (! $this->isStarted) {
            throw new RuntimeException('not started');
        }
    }

    public function validateStarted(): bool
    {
        return $this->isStarted;
    }

    public function ensureStarted(): void
    {
        $this->isStarted = true;
    }
}
