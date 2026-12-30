<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use RuntimeException;

/**
 * Thrown when the workers that handle hooks cannot be started.
 */
final class HookWorkerNotStarted extends RuntimeException
{
    /**
     * The signals of the workers cannot be blocked.
     */
    public static function signalsNotPrepared(): self
    {
        return new self('Could not prepare signals for hook workers.');
    }

    /**
     * A worker cannot be forked.
     */
    public static function notForked(): self
    {
        return new self('Could not fork a hook worker.');
    }
}
