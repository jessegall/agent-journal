<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('agents_delete')]
#[Description('agents.mcp.tools.delete.description')]
#[Policy(Agent::class, Authorize::Delete)]
final class DeleteAgentTool extends CommandTool
{
    protected string $command = DeleteAgentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['agent' => $schema->string()->description(__('agents.mcp.tools.delete.agent.description'))->required()];
    }
}
