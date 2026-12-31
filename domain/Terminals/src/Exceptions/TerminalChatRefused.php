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
     * No terminal has the chat open, so nothing can start in it.
     */
    public static function notConnected(): self
    {
        return new self('terminal_chat.not_connected', __('terminals.refused.not_connected'));
    }

    /**
     * The agent cannot go on without a terminal from here, for the reason given.
     */
    public static function cannotGoOn(string $reason): self
    {
        return new self('terminal_chat.cannot_go_on', $reason);
    }

    /**
     * The chat went on since the start was asked for, or is not that of this agent, owner, inbox and project.
     */
    public static function changed(): self
    {
        return new self('terminal_chat.changed', __('terminals.refused.changed'));
    }
}
