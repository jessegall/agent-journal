<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellCommandClassifyTool;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent classifies a program the journal did not know: the tool sends the one classify command with the program and
 * the group it was given and answers the classification's id.
 */
#[TestsMcpTool(ShellCommandClassifyTool::class)]
final class ShellCommandClassifyToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');

        return ToolCall::by($start)
            ->arguments(['program' => 'acme-counter', 'group' => 'script', 'request_key' => 'classify-1'])
            ->reply(ClassifyShellCommandCommand::class, new RecordIdentity('core.shell.shell-command-classification', '01m8zd0000000000000000000a'))
            ->expects(ClassifyShellCommandCommand::class, [
                'program' => 'acme-counter',
                'group' => ShellCommandGroup::Script,
            ]);
    }
}
