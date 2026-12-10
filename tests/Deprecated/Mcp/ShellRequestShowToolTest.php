<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Mcp\Tools\ShellRequestShowTool;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Processes\HoldsShellRequests;
use Tests\Support\Seeding\TestJournal;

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
