<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ToolRegistration\Mcp;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalReadTool;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * Reads a registered record a second way.
 */
#[IsReadOnly]
#[Name('fixture_read')]
#[Description('Reads a registered record a second way.')]
final class DuplicateNamedReadTool extends JournalReadTool
{
    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return ToolResult::succeeded([], []);
    }
}
