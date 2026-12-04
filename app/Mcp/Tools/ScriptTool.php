<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Data\ToolResult;

abstract class ScriptTool extends JournalWriteTool
{
    final protected function present(mixed $commandReply): ToolResult
    {
        return ToolResult::succeeded(['result' => $commandReply]);
    }
}
