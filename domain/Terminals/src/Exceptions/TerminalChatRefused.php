<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a terminal chat cannot go on in the journal's own containers.
 */
final class TerminalChatRefused extends DomainRefusal
{
    /**
     * The journal holds no login of the driver, and a container cannot use the one on the user's machine.
     */
    public static function accountMissing(string $driver): self
    {
        return new self('terminal_chat.account_missing', __('terminals.refused.account_missing', [
            'driver' => $driver,
        ]));
    }

    /**
     * No terminal has the chat open, so nothing can start in it.
     */
    public static function notConnected(): self
    {
        return new self('terminal_chat.not_connected', __('terminals.refused.not_connected'));
    }

    /**
     * A terminal still has the chat open.
     */
    public static function stillOpen(): self
    {
        return new self('terminal_chat.still_open', __('terminals.refused.still_open'));
    }

    /**
     * The chat went on since the start was asked for, or is not that of this agent, owner, inbox and project.
     */
    public static function changed(): self
    {
        return new self('terminal_chat.changed', __('terminals.refused.changed'));
    }
}
