<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('agents_update')]
#[Description('agents.mcp.tools.update.description')]
final class UpdateAgentTool extends CommandTool
{
    protected string $command = UpdateAgentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('agents.mcp.tools.update.agent.description'))->required(),
            'name' => $schema->string()->description(__('agents.mcp.tools.update.name.description'))->required(),
        ];
    }
}
