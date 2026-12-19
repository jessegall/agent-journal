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
     * The journal holds no login of the program, and a container cannot use the one on the user's machine.
     */
    public static function accountMissing(string $program): self
    {
        return new self('terminal_chat.account_missing', __('terminals.refused.account_missing', [
            'program' => $program,
        ]));
    }

    /**
     * A terminal still has the chat open.
     */
    public static function stillOpen(): self
    {
        return new self('terminal_chat.still_open', __('terminals.refused.still_open'));
    }
}
