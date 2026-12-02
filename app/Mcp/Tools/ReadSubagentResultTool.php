<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\ReadSubagentResult\ReadSubagentResultCommand;
use App\Agents\Data\SubagentResultData;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('agents_result')]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Dispatches(ReadSubagentResultCommand::class)]
#[Description('Read the result of a job you delegated: pending while it runs, then its outcome with the report or the reason it ended. Use a fresh request_key to look again later.')]
final class ReadSubagentResultTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return ['job_id' => $this->recordIdArgument($schema)];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new ReadSubagentResultCommand($arguments->ulid('job_id'));
    }

    /**
     * @param  SubagentResultData  $result
     */
    protected function present(mixed $result): ToolResult
    {
        return ToolResult::succeeded($result->toArray(), []);
    }
}
