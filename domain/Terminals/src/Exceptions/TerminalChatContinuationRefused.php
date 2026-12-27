<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Thrown when a terminal chat cannot be taken up: it is open in another terminal, no terminal requested it, its owner
 * did not allow it, the request ran out, or the terminal names another version or secret than the chat holds.
 */
final class TerminalChatContinuationRefused extends ConflictHttpException
{
    /**
     * The refusal of a chat that is open in another terminal.
     */
    public static function stillOpen(): self
    {
        return new self(__('terminals.continuation.still_open'));
    }

    /**
     * The refusal of a chat no terminal waits to take up now.
     */
    public static function notRequested(): self
    {
        return new self(__('terminals.continuation.not_requested'));
    }

    /**
     * The refusal to allow a request after another one came in, which the page shows now.
     */
    public static function anotherRequest(): self
    {
        return new self(__('terminals.continuation.another_request'));
    }

    /**
     * The refusal of a continuation its owner has not allowed, or that another terminal requested.
     */
    public static function notAllowed(): self
    {
        return new self(__('terminals.continuation.not_allowed'));
    }

    /**
     * The refusal of a terminal its owner refused in the chat.
     */
    public static function refused(): self
    {
        return new self(__('terminals.continuation.refused'));
    }

    /**
     * The refusal of a terminal that showed an earlier version of the chat.
     */
    public static function changed(): self
    {
        return new self(__('terminals.continuation.changed'));
    }
}
