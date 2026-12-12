<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes an agent\'s name.')]
final class UpdateAgentTool extends CommandTool
{
    protected string $name = 'agents_update';

    protected string $command = UpdateAgentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('The id of the agent.')->required(),
            'name' => $schema->string()->description('The agent\'s new name.')->required(),
        ];
    }
}
