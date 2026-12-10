<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Dtos\AgentStart;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('dispatch_subagent')]
#[DispatchesCommand(DispatchSubagentCommand::class)]
#[Description('Dispatch a child agent: it starts like any agent on the driver, account, model, effort and profile you name, and the brief is the first message in the inbox you share with it. Reply and follow up there; you are told once when it stops. Keep request_key when retrying.')]
final class DispatchSubagentTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->max(AgentStart::NAME_CHARACTER_LIMIT)->required(),
            'profile_key' => $schema->string()->max(100)->required(),
            'driver' => $schema->string()->max(64)->required(),
            'account_id' => $schema->string()->required(),
            'model' => $schema->string()->max(128)->required(),
            'effort' => $schema->string()->max(32)->required(),
            'brief' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        return new DispatchSubagentCommand(AgentDispatch::validateAndCreate($arguments));
    }

    /**
     * @param  Option<DispatchedAgentData>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $dispatched = $replied->get();

        return ToolResult::succeeded($dispatched, []);
    }
}
