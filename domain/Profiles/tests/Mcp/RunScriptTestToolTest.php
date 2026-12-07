<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use Domain\Profiles\Mcp\Tools\RunScriptTestTool;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Data\ScriptTestRunReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(RunScriptTestTool::class)]
final class RunScriptTestToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
    }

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
            ->reply(RunScriptTestCommand::class, new ScriptTestRunReceipt((string) Str::ulid(), 0, false, []))
            ->expects(RunScriptTestCommand::class);
    }
}
