<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Shell\ShellRequestView;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * Shows a held command request: its line, state, the steps it waits on and the next one, its proposals and readers.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[Description(
    'A held command request: its line, its state, the steps it still waits on and the next one, and its proposals and readers.',
)]
final class ShellRequestShowTool extends JournalReadTool
{
    public const string NAME = 'shell_requests_show';

    public function __construct(private readonly ShellRequestView $requests) {}

    public function schema(JsonSchema $schema): array
    {
        return ['request' => $this->recordIdArgument($schema)];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return ToolResult::succeeded($this->requests->show($arguments->ulid('request')));
    }
}
