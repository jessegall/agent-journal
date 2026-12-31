<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * A command that needs the password of a user, which no agent can give.
 */
final class PasswordOnlyByUser extends DomainRefusal
{
    /**
     * Refuses the command to an agent.
     */
    public static function refused(): self
    {
        return new self('command.password_only_by_user', __('core.mcp.command_tool.password_only_by_user'));
    }
}
