<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('agents_report')]
#[Dispatches(SubmitSubagentReportCommand::class)]
#[VisibleToProfiles(
    DiscoveryProfile::Agent,
    DiscoveryProfile::WritingSubagent,
    DiscoveryProfile::ReadOnlySubagent,
)]
#[Description('Report on the job you were delegated: the report replies to its brief and ends the job, so send it once, last.')]
final class SubmitSubagentReportTool extends MessageWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'job_id' => $this->recordIdArgument($schema),
            'body' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new SubmitSubagentReportCommand($arguments->ulid('job_id'), $arguments->text('body'));
    }

    protected function payload(mixed $messageId): array
    {
        return ['message_id' => $messageId];
    }
}
