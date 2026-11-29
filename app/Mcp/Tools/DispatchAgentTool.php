<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\DispatchAgent\DispatchAgentCommand;
use App\Agents\Commands\DispatchAgent\DispatchPending;
use App\Agents\Commands\DispatchAgent\DispatchReceipt;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArguments;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Values\ProfileKey;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Symfony\Component\Uid\Ulid;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('dispatch_agent')]
#[Dispatches(DispatchAgentCommand::class)]
#[Description('Start a helper on a profile to do the work you describe: in your own project\'s folder unless source_type and source_id name another place, as a Git worktree of its own for a writer and the files directly for a reader unless workspace_mode says otherwise. A helper on another project needs its owner\'s approval.')]
final class DispatchAgentTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'name' => $schema->string()->max(120)->required(),
            'work' => $schema->string()->max(20000)->required(),
            'source_type' => $this->caseArgument($schema, ProjectSourceType::class),
            'source_id' => $this->optionalRecordIdArgument($schema),
            'workspace_mode' => $this->caseArgument($schema, WorkspaceMode::class),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new DispatchAgentCommand(
            self::startIdOf($arguments->text('request_key')),
            ProfileKey::from($arguments->text('profile')),
            $arguments->text('name'),
            $arguments->text('work'),
            $arguments->optionalEnum('source_type', ProjectSourceType::class),
            $arguments->optionalUlid('source_id'),
            $arguments->optionalEnum('workspace_mode', WorkspaceMode::class),
        );
    }

    /**
     * @param  DispatchReceipt|DispatchPending  $commandReply
     */
    protected function present(mixed $commandReply): ToolResult
    {
        if ($commandReply instanceof DispatchPending) {
            return ToolResult::succeeded([
                'status' => 'waiting_for_owner_approval',
                'dispatch_request_id' => $commandReply->requestId,
            ]);
        }

        return ToolResult::succeeded([
            'status' => 'started',
            'agent_id' => $commandReply->agentId,
            'session_id' => $commandReply->sessionId,
            'project_id' => $commandReply->projectId,
            'environment_id' => $commandReply->environmentId,
            'workspace_mode' => $commandReply->mode->value,
            'access' => $commandReply->writes ? 'reads and writes' : 'reads only',
        ]);
    }

    /**
     * The helper's start id, the same for every call under one request key, so a repeated call finds its first start.
     */
    private static function startIdOf(string $requestKey): string
    {
        $digest = substr(hash('sha256', "dispatch_agent|{$requestKey}", true), 0, 16);

        return strtolower(Ulid::fromBinary($digest)->toBase32());
    }
}
