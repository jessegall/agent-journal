<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * @deprecated
 */
abstract class ScriptTool extends JournalWriteTool
{
    /**
     * @param  Option<mixed>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $commandReply = $replied->get();

        return ToolResult::succeeded(['result' => $commandReply]);
    }
}
