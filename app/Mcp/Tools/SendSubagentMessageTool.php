<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\SendSubagentMessage\SendSubagentMessageCommand;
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

/**
 * Sends the child of an open job the caller delegated what it forgot or means, and answers the message's id.
 */
#[Name('agents_send')]
#[IsDestructive(false)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Dispatches(SendSubagentMessageCommand::class)]
#[Description('Tell the agent working on a job you delegated what you forgot or mean, while the job is open; it reaches the agent at once as a reply to its brief.')]
final class SendSubagentMessageTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->string()->required(),
            'body' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new SendSubagentMessageCommand($arguments->text('job_id'), $arguments->text('body'));
    }

    protected function present(mixed $messageId): ToolResult
    {
        return ToolResult::succeeded(['message_id' => $messageId]);
    }
}
