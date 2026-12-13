<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('agents.mcp.tools.delete.description')]
final class DeleteAgentTool extends CommandTool
{
    protected string $name = 'agents_delete';

    protected string $command = DeleteAgentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('agents.mcp.tools.delete.agent.description'))->required(),
        ];
    }
}
