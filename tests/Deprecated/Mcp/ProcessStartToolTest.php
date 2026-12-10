<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ProcessStartTool;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Data\StartedProcess;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent starts a watched command: the tool sends the one start command with the line, name, folder and group it was
 * given and answers the output number.
 */
#[TestsMcpTool(ProcessStartTool::class)]
final class ProcessStartToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');

        return ToolCall::by($start)
            ->arguments([
                'command' => 'composer test',
                'name' => 'backend test suite',
                'folder' => 'packages/api',
                'group' => 'test',
                'request_key' => 'start-1',
            ])
            ->reply(StartProcessCommand::class, new StartedProcess(12))
            ->expects(StartProcessCommand::class, [
                'line' => 'composer test',
                'name' => 'backend test suite',
                'folder' => 'packages/api',
                'group' => ShellCommandGroup::Test,
            ]);
    }
}
