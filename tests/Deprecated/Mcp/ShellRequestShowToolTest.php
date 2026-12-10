<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellRequestShowTool;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Processes\HoldsShellRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent reads the command request the journal holds for its line, with the steps it still waits on.
 */
#[TestsMcpTool(ShellRequestShowTool::class)]
final class ShellRequestShowToolTest extends McpToolEntryTestCase
{
    use HoldsShellRequests;

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);

        return ToolCall::by($start)->arguments(['request' => $request]);
    }
}
