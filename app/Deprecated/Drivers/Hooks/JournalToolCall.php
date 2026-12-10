<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Deprecated\Drivers\Contracts\DriverCall;
use App\Deprecated\Drivers\Hooks\Enums\ToolAllowance;
use Closure;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;

/**
 * A native call to the journal's own MCP server, its tool search or its resources. The bus guard judges the journal
 * call itself, so the hook neither walks the stack again nor adds reminders or transitions: it lets the call through.
 *
 * @deprecated
 */
final readonly class JournalToolCall implements DriverCall
{
    private function __construct(private DriverReply $reply) {}

    /**
     * Before the call: allowed, so the driver asks no user; the bus guard judges what the journal call does.
     */
    public static function starting(ToolAllowance $allowance): self
    {
        return new self(DriverReplyShape::allowTool([], $allowance));
    }

    /**
     * After the call: the empty reply of a hook that only reports.
     */
    public static function finished(): self
    {
        return new self(DriverReply::emptyObject());
    }

    public function walksStack(): bool
    {
        return false;
    }

    public function replyWith(Closure $byJournal): DriverReply
    {
        return $this->reply;
    }
}
