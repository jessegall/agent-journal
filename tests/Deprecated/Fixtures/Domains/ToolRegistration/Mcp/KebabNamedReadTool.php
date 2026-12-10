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
 * Reads a registered record under a kebab name.
 */
#[IsReadOnly]
#[Name('fixture-read')]
#[Description('Reads a registered record under a kebab name.')]
final class KebabNamedReadTool extends JournalReadTool
{
    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return ToolResult::succeeded([], []);
    }
}
