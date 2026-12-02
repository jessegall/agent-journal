<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * An owner's assignment to a root agent could not be made or changed.
 */
final class SubagentAssignmentRefused extends RuntimeException implements CommandRefusal
{
    public static function notYourMessage(string $messageId): self
    {
        return new self("Message {$messageId} is not yours, so it cannot authorize delegated work.");
    }

    public static function outsideTheConversation(string $messageId, string $agentId): self
    {
        return new self("Message {$messageId} is not in a conversation agent {$agentId} is in.");
    }

    public static function anotherOpen(string $agentId, string $assignmentId): self
    {
        return new self("Agent {$agentId} already holds open assignment {$assignmentId}: close it first.");
    }

    public static function ofAnotherAgent(string $assignmentId, string $agentId): self
    {
        return new self("Assignment {$assignmentId} is not agent {$agentId}'s.");
    }
}
