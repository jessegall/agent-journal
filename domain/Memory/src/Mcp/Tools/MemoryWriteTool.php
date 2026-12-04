<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Tools\JournalWriteTool;

abstract class MemoryWriteTool extends JournalWriteTool
{
    final protected function present(mixed $memoryId): ToolResult
    {
        return ToolResult::succeeded(['memory_id' => $memoryId]);
    }
}
