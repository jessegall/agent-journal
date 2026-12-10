<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\RetryProcessTool;
use App\Deprecated\Processes\Commands\RetryProcessRun\RetryProcessRunCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(RetryProcessTool::class)]
final class RetryProcessToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $line = 'cat composer.json';
        $run = $journal->actAs('Builder')->createProcessRun('Read settings', $line);
        $retry = RecordIdentity::read($run->getMorphClass(), Str::lower((string) Str::ulid()));

        return ToolCall::by($start)
            ->arguments(['run_id' => $run->id, 'command' => $line, 'request_key' => 'tool-1'])
            ->reply(RetryProcessRunCommand::class, $retry)
            ->expects(RetryProcessRunCommand::class, ['runId' => $run->id, 'line' => $line, 'requestKey' => 'tool-1']);
    }
}
