<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\SearchTool;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent searches the journal's records and passages by words.
 */
#[TestsMcpTool(SearchTool::class)]
final class SearchToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Agent'))->arguments(['query' => 'release notes']);
    }
}
