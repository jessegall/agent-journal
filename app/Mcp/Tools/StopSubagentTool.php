<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Name('agents_stop')]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Dispatches(StopSubagentCommand::class)]
#[Description('Stop a job you delegated: it ends as cancelled unless it already ended, and its child stops. Answers the outcome the job holds.')]
final class StopSubagentTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return ['job_id' => $this->recordIdArgument($schema)];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new StopSubagentCommand($arguments->ulid('job_id'));
    }

    /**
     * @param  string  $outcome
     */
    protected function present(mixed $outcome): ToolResult
    {
        return ToolResult::succeeded(['outcome' => $outcome], []);
    }
}
