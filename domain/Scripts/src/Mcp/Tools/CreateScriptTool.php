<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Saves a script, written in the script language, that runs on the hooks and events of every agent.')]
final class CreateScriptTool extends CommandTool
{
    protected string $name = 'scripts_create';

    protected string $command = CreateScriptCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('A short name for the script.')->required(),
            'source' => $schema->string()->description('The script: ON a trigger, its statements, END.')->required(),
        ];
    }
}
