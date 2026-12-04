<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArguments;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('script_test')]
#[Dispatches(RunScriptTestCommand::class)]
#[Description('Rehearse the current working script against the selected recorded hook or exported event.')]
final class RunScriptTestTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'working_version' => $schema->integer()->min(0)->required(),
            'scenario' => $schema->object()
                ->description('A protocol and a list of steps. Each step names a trigger and can supply payload as JSON text.')
                ->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        return new RunScriptTestCommand(
            $arguments->profileKey('profile'),
            $arguments->wholeNumber('working_version'),
            $arguments->data('scenario', ScriptScenario::class),
        );
    }
}
