<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Mcp\Tools\MoveProcessOutputTool;
use App\Processes\Commands\MoveOutput\MoveOutputCommand;
use PhpOption\Some;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(MoveProcessOutputTool::class)]
final class MoveProcessOutputToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $run = $journal->actAs('Builder')->createProcessRun('Read settings', 'cat composer.json');

        return ToolCall::by($start)
            ->arguments(['run_id' => $run->id, 'request_key' => 'tool-1'])
            ->reply(MoveOutputCommand::class, Some::create(12))
            ->expects(MoveOutputCommand::class, ['runId' => $run->id]);
    }
}
