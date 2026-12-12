<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * Something an agent can say it waits for, such as a command it started in the background.
 */
interface Awaitable
{
    /**
     * Whether an agent may wait for it now: a command only while it still runs.
     */
    public function allowsAwait(): bool;
}
