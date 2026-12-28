<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Queue\NullQueue;
use Override;

/**
 * A queue that holds no jobs and reports the counts a test sets.
 */
final class CountedQueue extends NullQueue
{
    /**
     * The jobs it reports as ready.
     */
    public int $pending = 0;

    /**
     * The jobs it reports as held back for later.
     */
    public int $delayed = 0;

    /**
     * The jobs it reports as taken by a worker.
     */
    public int $reserved = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pendingSize($queue = null): int
    {
        return $this->pending;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delayedSize($queue = null): int
    {
        return $this->delayed;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reservedSize($queue = null): int
    {
        return $this->reserved;
    }
}
