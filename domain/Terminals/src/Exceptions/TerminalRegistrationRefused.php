<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Thrown when a terminal registers with a start code that made a chat for another registration.
 */
final class TerminalRegistrationRefused extends ConflictHttpException
{
    /**
     * The refusal of a start code that made a chat with other choices or another token, or whose chat went on since.
     */
    public static function alreadyUsed(): self
    {
        return new self(__('terminals.registration.already_used'));
    }
}
