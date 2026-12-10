<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Tools\JournalWriteTool;
use PhpOption\Option;

/**
 * @deprecated
 */
abstract class MemoryWriteTool extends JournalWriteTool
{
    /**
     * @param  Option<mixed>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $memoryId = $replied->get();

        return ToolResult::succeeded(['memory_id' => $memoryId]);
    }
}
