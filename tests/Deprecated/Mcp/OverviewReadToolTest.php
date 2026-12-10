<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\OverviewReadTool;
use Tests\Deprecated\Support\Entries\Attributes\Generated;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The entry test of the tool OverviewReadTool, as the generator wrote it.
 */
#[Generated]
#[TestsMcpTool(OverviewReadTool::class)]
final class OverviewReadToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Agent'));
    }
}
