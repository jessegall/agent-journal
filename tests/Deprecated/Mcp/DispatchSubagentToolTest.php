<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Deprecated\Mcp\Tools\DispatchSubagentTool;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent dispatches a child: the tool makes the dispatch from its arguments whole and sends the one dispatch
 * command, naming the child, the inbox the two share and the brief's message.
 */
#[TestsMcpTool(DispatchSubagentTool::class)]
final class DispatchSubagentToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');
        $accountId = strtolower((string) Str::ulid());
        $arguments = [
            'name' => 'Reader',
            'driver' => 'claude',
            'account_id' => $accountId,
            'model' => 'haiku',
            'effort' => 'low',
            'brief' => 'Read the code.',
        ];
        $dispatched = new DispatchedAgentData((string) Str::ulid(), (string) Str::ulid(), (string) Str::ulid());

        return ToolCall::by($start)
            ->arguments([...$arguments, 'request_key' => 'dispatch-1'])
            ->reply(DispatchSubagentCommand::class, $dispatched)
            ->expects(DispatchSubagentCommand::class, ['dispatch' => AgentDispatch::from($arguments)]);
    }
}
