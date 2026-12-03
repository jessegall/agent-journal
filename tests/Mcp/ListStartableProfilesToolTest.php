<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\ListStartableProfilesTool;
use App\Profiles\Data\ProfileBase;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A main agent lists the subagent profiles it may start, each with the key agents_start takes; the list follows the
 * delegation rights its session froze.
 */
#[TestsMcpTool(ListStartableProfilesTool::class)]
final class ListStartableProfilesToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Lead'));
    }

    public function test_a_main_agent_lists_each_subagent_profile_it_can_start(): void
    {
        $start = $this->journal->owner()->signedStart('Main');

        $response = $this->journal->mcpTool($start, ListStartableProfilesTool::NAME, []);
        $listed = json_decode((string) $response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(
            [ProfileBase::readOnlySubagent()->key, ProfileBase::writingSubagent()->key],
            array_column($listed['profiles'], 'key'),
        );
    }
}
