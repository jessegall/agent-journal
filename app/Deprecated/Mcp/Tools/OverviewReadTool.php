<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\McpOverviewReader;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * overview_read: the caller's session, the state its stack answers from and each owner's counts of its work.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('overview_read')]
#[Description('Your agent and session, the state your stack answers from, and counts of the work you hold with the call that lists it. Read this first.')]
final class OverviewReadTool extends JournalReadTool
{
    protected array|null $meta = ['anthropic/alwaysLoad' => true];

    public function __construct(private readonly McpOverviewReader $overview) {}

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->required(),
            'agent_id' => $schema->string()->required(),
            'session_id' => $schema->string()->required(),
            'stack_state' => $schema->string()->nullable()->required(),
            'sections' => $schema->object()->required(),
            'next_actions' => $schema->array()->required(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->overview->read();
    }
}
