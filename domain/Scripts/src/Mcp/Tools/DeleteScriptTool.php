<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a script.')]
final class DeleteScriptTool extends CommandTool
{
    protected string $name = 'scripts_delete';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description('The id of the script.')->required(),
        ];
    }

    /**
     * The command the request asks for: deletes the script.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteScriptCommand($actor->getKey(), $request->string('script')->toString());
    }
}
