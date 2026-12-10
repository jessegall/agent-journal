<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellRequestSampleTool;
use App\Deprecated\Shell\Commands\StartSample\StartSampleCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Processes\HoldsShellRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent starts the sample run a permit allows: the tool sends the one start command and names the run.
 */
#[TestsMcpTool(ShellRequestSampleTool::class)]
final class ShellRequestSampleToolTest extends McpToolEntryTestCase
{
    use HoldsShellRequests;

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);

        return ToolCall::by($start)
            ->arguments(['request' => $request, 'permit' => 'permit-1', 'request_key' => 'sample-1'])
            ->reply(StartSampleCommand::class, new RecordIdentity('core.processes.process-run', (string) Str::ulid()))
            ->expects(StartSampleCommand::class, [
                'shellRequestId' => $request,
                'permitId' => 'permit-1',
            ]);
    }
}
