<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RecordToolCall\RecordToolCallCommand;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Models\AgentToolCall;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Agents\TestAgent;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An MCP tool call of an agent is kept in its tool call log with what it sent, the text it got back, its outcome and
 * how long it took, a refused call too; the log keeps only the newest AgentToolCall::LOG_LIMIT calls.
 */
#[TestsCommand(RecordToolCallCommand::class)]
final class RecordToolCallTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_tool_call_is_kept_with_what_it_sent_and_the_reply_it_got(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $call = new RecordedToolCall('projects_list', '{}', '{"projects":[]}', AgentToolCall::OUTCOME_SUCCEEDED, 12);

        $this->journal->runAsStart($start, new RecordToolCallCommand($start->agent->id, $call));

        $logged = AgentResolver::one($start->agent->id)->resolve()->newest_tool_calls->sole();
        $this->assertSame(
            [$call->tool, $call->arguments, $call->reply, $call->milliseconds],
            [$logged->tool, $logged->arguments, $logged->answer, $logged->milliseconds],
        );
        $this->assertFalse($logged->isRefused());
    }

    public function test_a_refused_call_is_kept_with_its_refusal_code(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $call = new RecordedToolCall('projects_list', '{"unknown":"value"}', '{}', 'invalid_arguments', 3);

        $this->journal->runAsStart($start, new RecordToolCallCommand($start->agent->id, $call));

        $logged = AgentResolver::one($start->agent->id)->resolve()->newest_tool_calls->sole();
        $this->assertTrue($logged->isRefused());
        $this->assertSame($call->outcome, $logged->outcome);
    }

    public function test_the_log_keeps_only_the_newest_calls(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $this->journal->withAgent('Planner', fn (TestAgent $planner) => $planner->logToolCalls(AgentToolCall::LOG_LIMIT));
        $call = new RecordedToolCall('newest', '{}', '{}', AgentToolCall::OUTCOME_SUCCEEDED, 1);

        $this->journal->runAsStart($start, new RecordToolCallCommand($start->agent->id, $call));

        $kept = AgentResolver::one($start->agent->id)->resolve()->newest_tool_calls;
        $this->assertCount(AgentToolCall::LOG_LIMIT, $kept);
        $this->assertSame(['newest', 'tool_1'], [$kept->first()?->tool, $kept->last()?->tool]);
    }
}
