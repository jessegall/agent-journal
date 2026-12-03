<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Dtos\AgentStart;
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
#[Name('dispatch_subagent')]
#[Dispatches(DispatchSubagentCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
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

    protected function command(ToolArguments $arguments): Command
    {
        return new DispatchSubagentCommand(AgentDispatch::validateAndCreate($arguments));
    }

    /**
     * @param  DispatchedAgentData  $dispatched
     */
    protected function present(mixed $dispatched): ToolResult
    {
        return ToolResult::succeeded($dispatched, []);
    }
}
