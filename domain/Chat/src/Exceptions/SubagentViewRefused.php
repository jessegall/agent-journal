<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * The subagent view was asked for the conversation of an agent no other agent dispatched.
 *
 * @deprecated
 */
final class SubagentViewRefused extends RuntimeException implements CommandRefusal
{
    public static function notSubagent(string $agentId): self
    {
        return new self("Agent {$agentId} was not dispatched by another agent, so it shares no inbox with a parent.");
    }
}
