<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Resources\StartedSubagentData;
use App\Mcp\Tools\StartSubagentTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A root agent delegates a job: the tool sends the one start command and names the job, the child, the pair's inbox
 * and the brief.
 */
#[TestsMcpTool(StartSubagentTool::class)]
final class StartSubagentToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');

        $started = StartedSubagentData::from([
            'job_id' => (string) Str::ulid(),
            'child_id' => (string) Str::ulid(),
            'inbox_id' => (string) Str::ulid(),
            'brief_id' => (string) Str::ulid(),
        ]);

        return ToolCall::by($start)
            ->arguments([
                'profile_key' => 'agent',
                'name' => 'Reader',
                'brief' => 'Read the code.',
                'request_key' => 'start-1',
            ])
            ->reply(StartSubagentCommand::class, $started)
            ->expects(
                StartSubagentCommand::class,
                ['profileKey' => 'agent', 'name' => 'Reader', 'brief' => 'Read the code.'],
            );
    }
}
