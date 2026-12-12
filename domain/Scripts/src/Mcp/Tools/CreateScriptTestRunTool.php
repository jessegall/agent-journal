<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\States\Enums\HookType;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description("Tests a script's working copy on hooks you make up, each with what the script must do with it. Nothing the script does is carried out. The user sees the run beside the script.")]
final class CreateScriptTestRunTool extends CommandTool
{
    protected string $name = 'script_test_runs_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        $triggers = array_column(HookType::cases(), 'name');
        $outcomes = array_column(ScriptTestOutcome::cases(), 'value');

        $case = $schema->object([
            'trigger' => $schema->string()->enum($triggers)->description('The hook, as a script names it after ON.')->required(),
            'situation' => $schema->string()->description('The case in a few words, such as a stop with open tasks.')->required(),
            'expected' => $schema->string()->enum($outcomes)->description('What the script must do with it.')->required(),
            'expectedText' => $schema->string()->description('A text its line, refusal or command must hold.'),
            'tool' => $schema->string()->description('The tool the hook is about, such as Bash.'),
            'command' => $schema->string()->description('The shell command the hook is about.'),
            'prompt' => $schema->string()->description('The text the user sent.'),
            'closingWords' => $schema->string()->description("The agent's last message before a stop."),
            'isAfterRefusedStop' => $schema->boolean()->description('Whether the stop before this one was refused.'),
        ]);

        return [
            'script' => $schema->string()->description('The id of the script.')->required(),
            'cases' => $schema->array()->items($case)->description('The cases, 1 to 50, in their order.')->required(),
        ];
    }

    /**
     * The command to run: tests the script.
     */
    protected function commandFor(Request $request): Command
    {
        $data = CreateScriptTestRunData::validateAndCreate(['cases' => $request->array('cases')]);

        return new CreateScriptTestRunCommand($request->string('script')->toString(), $data);
    }
}
