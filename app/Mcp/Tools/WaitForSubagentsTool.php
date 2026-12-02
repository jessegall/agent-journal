<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\WaitForSubagents\WaitForSubagentsCommand;
use App\Agents\Data\SubagentResultsData;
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
#[Name('agents_wait')]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Dispatches(WaitForSubagentsCommand::class)]
#[Description('Wait on up to eight jobs you delegated: answers each result in order, pending ones too, and keeps you from stopping until they all ended. Read a result with agents_result.')]
final class WaitForSubagentsTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'job_ids' => $schema->array()->items($schema->string())->min(1)->max(WaitForSubagentsCommand::JOB_LIMIT)
                ->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new WaitForSubagentsCommand($arguments->list('job_ids'));
    }

    /**
     * @param  SubagentResultsData  $results
     */
    protected function present(mixed $results): ToolResult
    {
        return ToolResult::succeeded($results->toArray(), []);
    }
}
