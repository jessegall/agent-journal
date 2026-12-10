<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellCommandWriteReaderTool;
use App\Deprecated\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent writes a classified program's reader: the tool sends the one command with the program and the reader it
 * was given and answers the classification's id.
 */
#[TestsMcpTool(ShellCommandWriteReaderTool::class)]
final class ShellCommandWriteReaderToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $definition = ['rules' => [['role' => 'summary', 'pattern' => '{failed:int} failed']], 'failure_field' => 'failed'];

        return ToolCall::by($start)
            ->arguments(['program' => 'acme-check', 'definition' => $definition, 'request_key' => 'reader-1'])
            ->reply(WriteShellCommandReaderCommand::class, new RecordIdentity('core.shell.shell-command-classification', '01m8zd0000000000000000000a'))
            ->expects(WriteShellCommandReaderCommand::class, ['program' => 'acme-check']);
    }
}
