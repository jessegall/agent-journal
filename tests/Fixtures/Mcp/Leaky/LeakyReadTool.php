<?php

declare(strict_types=1);

namespace Tests\Fixtures\Mcp\Leaky;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Models\RetainedPage;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalReadTool;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * A read tool that queries a model itself, so the Mcp rules can be shown naming it.
 */
#[Name('leaky_read')]
final class LeakyReadTool extends JournalReadTool
{
    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return ToolResult::succeeded(['pages' => RetainedPage::query()->count()], []);
    }
}
