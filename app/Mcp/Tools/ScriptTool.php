<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;

#[VisibleToProfiles(DiscoveryProfile::ScriptEditor)]
abstract class ScriptTool extends JournalWriteTool
{
    final protected function present(mixed $commandReply): ToolResult
    {
        return ToolResult::succeeded(['result' => $commandReply]);
    }
}
