<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Makes an existing actor an agent, with a name and the next agent number.')]
final class CreateAgentTool extends CommandTool
{
    protected string $name = 'agents_create';

    protected string $command = CreateAgentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'participant' => $schema->string()->description('The id of the actor that becomes the agent.')->required(),
            'name' => $schema->string()->description('The agent\'s name.')->required(),
            'account' => $schema->string()->description('The id of the account the agent runs on.')->required(),
            'driver' => $schema->string()->description('The driver the agent runs on, such as claude.stream-json.')->required(),
            'model' => $schema->string()->description('The model the agent runs, such as sonnet.')->required(),
            'effort' => $schema->string()->description('The effort the agent runs at, such as medium.')->required(),
        ];
    }
}
