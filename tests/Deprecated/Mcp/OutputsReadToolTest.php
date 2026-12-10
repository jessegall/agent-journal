<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\OutputsReadTool;
use App\Deprecated\Processes\Commands\ReadNumberedOutput\ReadNumberedOutputCommand;
use App\Deprecated\Processes\Data\NumberedOutputRead;
use App\Deprecated\Processes\Data\OutputTail;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessOutput;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent reads the last lines of its own run's output through the command that also records the range it read.
 */
#[TestsMcpTool(OutputsReadTool::class)]
final class OutputsReadToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $run = $journal->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->outputNumbered('Read')
            ->processRunCalled('Read');
        $number = ProcessOutput::query()->ofRun($run->id)->first()?->number;

        return ToolCall::by($start)
            ->arguments(['output' => $number, 'stream' => 'stdout', 'request_key' => 'read-1'])
            ->reply(ReadNumberedOutputCommand::class, new NumberedOutputRead(
                'run-1',
                ['make exited with code 0'],
                new OutputTail('diagnostic output', 'stdout', "done\n", 0, 5),
            ))
            ->expects(ReadNumberedOutputCommand::class, [
                'number' => $number,
                'stream' => OutputStream::Stdout,
                'lines' => 200,
            ]);
    }
}
