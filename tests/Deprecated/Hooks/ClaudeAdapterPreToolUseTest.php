<?php

declare(strict_types=1);

namespace Tests\Deprecated\Hooks;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Drivers\Claude\ClaudeAdapter;
use App\Deprecated\Drivers\Hooks\Data\HookResponse;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\TestCase;

/**
 * Claude Code's own subagents stay refused, played from recorded payloads: the parent's call of its Agent tool and a
 * child's own tool call are both answered with the journal's refusal before any state listens.
 */
#[TestsHook(ClaudeAdapter::PROTOCOL, HookEvent::PreToolUse)]
final class ClaudeAdapterPreToolUseTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'hook_calls'];

    private const string ROUTE = 'hooks.reply';

    public function test_the_parents_call_of_its_subagent_tool_is_refused(): void
    {
        $this->assertRefused('unknown tool');
    }

    public function test_a_tool_call_from_inside_a_native_subagent_is_refused(): void
    {
        $this->assertRefused('subagent tool call');
    }

    private function assertRefused(string $recording): void
    {
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('ClaudeCode')->sentPayload($recording);
        $target = route(self::ROUTE, ['driver' => ClaudeAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $reason = $this->app->make(AgentTextRenderer::class)->render('core.drivers.driver_subagents');
        $refusal = HookResponse::from(DriverReplyShape::denyTool($reason, []));
        $response->assertOk()->assertExactJson($refusal->toArray());
        $this->assertDatabaseCount('hook_calls', 0);
    }
}
