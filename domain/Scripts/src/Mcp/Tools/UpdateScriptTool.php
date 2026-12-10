<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a script; what is left out stays.')]
final class UpdateScriptTool extends CommandTool
{
    protected string $name = 'scripts_update';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description('The id of the script.')->required(),
            'name' => $schema->string()->description('A short name for the script.'),
            'source' => $schema->string()->description('The script: ON a trigger, its statements, END.'),
        ];
    }

    /**
     * The command the request asks for: updates the script.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['name', 'source']);
        $data = UpdateScriptData::validateAndCreate($changes);

        return new UpdateScriptCommand($actor->getKey(), $request->string('script')->toString(), $data);
    }
}
