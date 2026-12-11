<?php

declare(strict_types=1);

namespace Domain\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Agents\Data\CreateAgentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Makes an existing actor an agent, with a name and the next agent number.')]
final class CreateAgentTool extends CommandTool
{
    protected string $name = 'agents_create';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'actor' => $schema->string()->description('The id of the actor that becomes the agent.')->required(),
            'name' => $schema->string()->description('The agent\'s name.')->required(),
            'account' => $schema->string()->description('The id of the account the agent runs on.')->required(),
        ];
    }

    /**
     * Makes the command that creates the agent.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateAgentData::validateAndCreate(['name' => $request->string('name')->toString()]);

        $participantId = $request->string('actor')->toString();

        $accountId = $request->string('account')->toString();

        return new CreateAgentCommand($actor->getKey(), $participantId, $accountId, $data, None::create());
    }
}
