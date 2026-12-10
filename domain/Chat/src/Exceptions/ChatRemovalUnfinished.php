<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use RuntimeException;

/**
 * A chat's removal that cannot finish yet: the job fails and runs again once the agents' sessions stopped.
 *
 * @deprecated
 */
final class ChatRemovalUnfinished extends RuntimeException
{
    public static function sessionStillRunning(): self
    {
        return new self('A chat agent still has a running session.');
    }
}
