<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\RunScriptTestTool;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Resources\ScriptTestRunResource;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(RunScriptTestTool::class)]
final class RunScriptTestToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments([
                'profile' => 'agent',
                'request_key' => 'script-one',
                'working_version' => 0,
                'scenario' => ['protocol' => 'claude-code', 'steps' => [['trigger' => 'prompt', 'payload' => '{}']]],
            ])
            ->reply(RunScriptTestCommand::class, new ScriptTestRunResource(
                (string) Str::ulid(), 0, 1, '', 'owner', false,
                new ScriptScenario('claude-code', [new ScriptScenarioStep('prompt')]), '/unused', [],
            ))
            ->expects(RunScriptTestCommand::class);
    }
}
