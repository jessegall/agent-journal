<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * A messaging write: one command run under the request key the caller sends, so sending it again under the same key
 * answers from its receipt instead of writing twice. Every profile sees it, as a subagent's work comes through its inbox.
 *
 * @deprecated
 */
abstract class MessageWriteTool extends JournalWriteTool
{
    /**
     * @param  Option<mixed>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $reply = $replied->get();

        return ToolResult::succeeded($this->payload($reply), []);
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(mixed $messageReply): array;
}
