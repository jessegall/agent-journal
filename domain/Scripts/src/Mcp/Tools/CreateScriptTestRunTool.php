<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\States\Enums\HookType;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('scripts.mcp.tools.create_test_run.description')]
final class CreateScriptTestRunTool extends CommandTool
{
    protected string $name = 'script_test_runs_create';

    protected string $command = CreateScriptTestRunCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $triggers = array_column(HookType::cases(), 'name');
        $outcomes = array_column(ScriptTestOutcome::cases(), 'value');

        $case = $schema->object([
            'trigger' => $schema->string()->enum($triggers)->description(__('scripts.mcp.tools.create_test_run.trigger.description'))->required(),
            'situation' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.situation.description'))->required(),
            'expected' => $schema->string()->enum($outcomes)->description(__('scripts.mcp.tools.create_test_run.expected.description'))->required(),
            'expectedText' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.expected_text.description')),
            'tool' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.tool.description')),
            'command' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.command.description')),
            'prompt' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.prompt.description')),
            'closingWords' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.closing_words.description')),
            'isAfterRefusedStop' => $schema->boolean()->description(__('scripts.mcp.tools.create_test_run.is_after_refused_stop.description')),
        ]);

        return [
            'script' => $schema->string()->description(__('scripts.mcp.tools.create_test_run.script.description'))->required(),
            'cases' => $schema->array()->items($case)->description(__('scripts.mcp.tools.create_test_run.cases.description'))->required(),
        ];
    }
}
