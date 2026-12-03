<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;

/**
 * A messaging write: one command run under the request key the caller sends, so sending it again under the same key
 * answers from its receipt instead of writing twice. Every profile sees it, as a subagent's work comes through its inbox.
 */
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent, DiscoveryProfile::ReadOnlySubagent)]
abstract class MessageWriteTool extends JournalWriteTool
{
    final protected function present(mixed $reply): ToolResult
    {
        return ToolResult::succeeded($this->payload($reply), []);
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(mixed $messageReply): array;
}
