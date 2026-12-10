<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\ScriptTool;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Data\ScriptScenario;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * @deprecated
 */
#[Name('script_tests_run')]
#[DispatchesCommand(RunScriptTestCommand::class)]
#[Description('Rehearse the current working script against the selected recorded hook or exported event.')]
final class RunScriptTestTool extends ScriptTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->required(),
            'working_version' => $schema->integer()->min(0)->required(),
            'scenario' => $schema->object()
                ->description('A protocol and steps. Each step names a trigger and can supply its payload as JSON text.')
                ->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $profile = $arguments->profileKey();
        $version = $arguments->wholeNumber('working_version');
        $scenario = $arguments->data('scenario', ScriptScenario::class);

        return new RunScriptTestCommand($profile, workingVersion: $version, scenario: $scenario);
    }
}
