<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\AgentToolCallLogService;
use App\Agents\Values\RecordedToolCall;
use App\Models\Agents\AgentToolCall;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Every MCP tool call of an agent is kept in its tool call log with what it sent, the text it got back, its outcome
 * and how long it took, a refused call too; the log keeps only the newest AgentToolCall::LOG_LIMIT calls.
 */
#[TestsMachinery(AgentToolCallLogService::class)]
final class AgentToolCallLogServiceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_tool_call_is_logged_with_what_it_sent_and_the_answer_it_got(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');

        $response = $this->journal->mcpTool($start, 'projects_list', []);

        $logged = AgentToolCall::findNewestOf($this->planner())->sole();
        $this->assertSame('projects_list', $logged->tool);
        $this->assertSame('{}', $logged->arguments);
        $this->assertSame($response->json('result.content.0.text'), $logged->answer);
        $this->assertFalse($logged->isRefused());
        $this->assertGreaterThanOrEqual(0, $logged->milliseconds);
    }

    public function test_a_refused_call_is_logged_with_the_refusals_code(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');

        $response = $this->journal->mcpTool($start, 'projects_list', ['unknown' => 'value']);

        $logged = AgentToolCall::findNewestOf($this->planner())->sole();
        $this->assertTrue($logged->isRefused());
        $this->assertSame($response->json('result.structuredContent.code'), $logged->outcome);
        $this->assertSame('{"unknown":"value"}', $logged->arguments);
    }

    public function test_the_log_keeps_only_the_newest_calls(): void
    {
        $this->journal->owner()->idleAgent('Planner');
        $log = $this->app->make(AgentToolCallLogService::class);

        foreach (range(0, AgentToolCall::LOG_LIMIT) as $number) {
            $log->record($this->planner(), new RecordedToolCall("tool_{$number}", '{}', '{}', 'ok', 1));
        }

        $kept = AgentToolCall::findNewestOf($this->planner());
        $this->assertCount(AgentToolCall::LOG_LIMIT, $kept);
        $this->assertSame(['tool_'.AgentToolCall::LOG_LIMIT, 'tool_1'], [$kept->first()?->tool, $kept->last()?->tool]);
    }

    private function planner(): ActorReference
    {
        return ActorReference::of($this->journal->agentCalled('Planner'));
    }
}
