<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('script_test_runs_create')]
#[Description('scripts.mcp.tools.create_test_run.description')]
#[Policy(Script::class, Authorize::Update)]
final class CreateScriptTestRunTool extends CommandTool
{
    protected string $command = CreateScriptTestRunCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $outcomes = array_column(ScriptTestOutcome::cases(), 'value');

        $case = $schema->object([
            'trigger' => $schema->string()
                ->description(__('scripts.mcp.tools.create_test_run.trigger.description'))
                ->required(),
            'situation' => $schema->string()
                ->description(__('scripts.mcp.tools.create_test_run.situation.description'))
                ->required(),
            'expected' => $schema->string()
                ->enum($outcomes)
                ->description(__('scripts.mcp.tools.create_test_run.expected.description'))
                ->required(),
            'expectedText' => $schema->string()->description(
                __('scripts.mcp.tools.create_test_run.expected_text.description'),
            ),
            'actorType' => $schema->string()
                ->description(__('scripts.mcp.tools.create_test_run.actor_type.description'))
                ->required(),
            'values' => $schema->object()->description(__('scripts.mcp.tools.create_test_run.values.description')),
        ]);

        return [
            'script' => $schema->string()
                ->description(__('scripts.mcp.tools.create_test_run.script.description'))
                ->required(),
            'cases' => $schema->array()
                ->items($case)
                ->description(__('scripts.mcp.tools.create_test_run.cases.description'))
                ->required(),
        ];
    }
}
