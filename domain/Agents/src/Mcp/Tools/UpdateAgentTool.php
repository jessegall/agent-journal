<?php

declare(strict_types=1);

namespace Domain\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Agents\Data\UpdateAgentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes an agent\'s name.')]
final class UpdateAgentTool extends CommandTool
{
    protected string $name = 'agents_update';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('The id of the agent.')->required(),
            'name' => $schema->string()->description('The agent\'s new name.')->required(),
        ];
    }

    /**
     * Makes the command that updates the agent.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = UpdateAgentData::validateAndCreate(['name' => $request->string('name')->toString()]);

        return new UpdateAgentCommand($actor->getKey(), $request->string('agent')->toString(), $data);
    }
}
