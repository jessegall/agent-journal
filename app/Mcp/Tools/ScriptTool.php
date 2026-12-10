<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use PhpOption\Option;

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
