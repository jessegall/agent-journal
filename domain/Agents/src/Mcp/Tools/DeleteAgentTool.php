<?php

declare(strict_types=1);

namespace Domain\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Mcp\CommandTool;
use Domain\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes an agent; its actor stays.')]
final class DeleteAgentTool extends CommandTool
{
    protected string $name = 'agents_delete';

    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('The id of the agent.')->required(),
        ];
    }

    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteAgentCommand($actor->getKey(), $request->string('agent')->toString());
    }
}
