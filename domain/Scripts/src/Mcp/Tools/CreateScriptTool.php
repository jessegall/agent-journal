<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Saves a script, written in the script language, that runs on the hooks and events of every agent.')]
final class CreateScriptTool extends CommandTool
{
    protected string $name = 'scripts_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('A short name for the script.')->required(),
            'source' => $schema->string()->description('The script: ON a trigger, its statements, END.')->required(),
        ];
    }

    /**
     * The command the request asks for: creates the script.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $values = $request->only(['name', 'source']);
        $data = CreateScriptData::validateAndCreate($values);

        return new CreateScriptCommand($actor->getKey(), $data);
    }
}
