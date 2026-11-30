<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Drivers\Enums\CodexTool;
use App\Hooks\Enums\HookEvent;
use App\Models\Drivers\HookCall;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\Hooks\SendsSignedHooks;
use Tests\Support\Recordings\TestScenario;
use Tests\TestCase;

/**
 * Every moment Codex's hooks reach the journal, sent as Codex sends it to POST hooks.answer, signed as a started agent
 * whose stack holds only its ready state: each is answered with a reply Codex reads and recorded for the session. A
 * failure notification, which Codex never sends, is refused, and so is a call to one of Codex's own subagent tools.
 */
#[TestsHook(DefaultDrivers::CODEX, HookEvent::SessionStart)]
#[TestsHook(DefaultDrivers::CODEX, HookEvent::UserPromptSubmit)]
#[TestsHook(DefaultDrivers::CODEX, HookEvent::PreToolUse)]
#[TestsHook(DefaultDrivers::CODEX, HookEvent::PostToolUse)]
#[TestsHook(DefaultDrivers::CODEX, HookEvent::Stop)]
#[TestsHook(DefaultDrivers::CODEX, HookEvent::SessionEnd)]
#[Group('end-to-end')]
final class CodexHooksTest extends TestCase
{
    use CommitsHookRows;
    use SendsSignedHooks;

    /**
     * The tables these tests commit to, the runtime its start opens included, emptied around each test.
     */
    private const array TABLES = [
        'agents',
        'agent_sessions',
        'agent_runtimes',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'links',
        'driver_conversations',
        'conversation_visits',
        'process_events',
        'part_runs',
        'process_runs',
        'command_requests',
    ];

    /**
     * The text every refusal of a program's own subagents names.
     */
    private const string OWN_SUBAGENTS_RULE = 'rule 36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->signReadyAgent();
    }

    /**
     * @return iterable<string, array{string, string, string|null}>
     */
    public static function moments(): iterable
    {
        yield 'session start' => ['codex/terminal-turn', 'SessionStart', null];

        yield 'prompt' => ['codex/terminal-turn', 'UserPromptSubmit', null];

        yield 'tool call' => ['codex/terminal-turn', 'PreToolUse', CodexTool::Bash->value];

        yield 'finished tool' => ['codex/terminal-turn', 'PostToolUse', CodexTool::Bash->value];

        yield 'stop' => ['codex/terminal-turn', 'Stop', null];
    }

    #[DataProvider('moments')]
    public function test_each_moment_is_answered_with_a_reply_codex_reads_and_recorded(
        string $scenario,
        string $event,
        string|null $tool,
    ): void {
        $this->assertRecordedMoment(DefaultDrivers::CODEX, $scenario, $event, $tool);
    }

    public function test_a_session_end_is_answered_and_recorded(): void
    {
        $body = '{"session_id":"session-redacted","hook_event_name":"SessionEnd","reason":"other"}';

        $reply = $this->hook(DefaultDrivers::CODEX, $body)->assertOk();

        $this->assertSame(0, $reply->json('exitCode'));
        $this->assertIsArray(json_decode((string) $reply->json('stdout'), true));
        $this->assertSame(1, HookCall::query()->authorizedFor($this->target())->count());
    }

    public function test_a_null_tool_response_is_refused(): void
    {
        $this->journal->scenario('codex/terminal-turn', function (TestScenario $turn): void {
            $recorded = $turn->toolHookBody('PostToolUse', CodexTool::Bash->value);
            $payload = json_decode($recorded, true, flags: JSON_THROW_ON_ERROR);
            $payload['tool_response'] = null;

            $this->hook(DefaultDrivers::CODEX, json_encode($payload, JSON_THROW_ON_ERROR))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('tool_response');
        });
    }

    public function test_a_failure_notification_codex_never_sends_is_refused(): void
    {
        $body = '{"session_id":"session-redacted","hook_event_name":"StopFailure","error":"authentication_failed"}';

        $this->hook(DefaultDrivers::CODEX, $body)->assertUnprocessable();
    }

    public function test_a_write_answers_through_codexs_own_adapter(): void
    {
        $this->journal->scenario('codex/refused-write', fn (TestScenario $turn) => $turn
            ->sendHook('PreToolUse', 2, function (string $body): void {
                $stdout = $this->hookOutput(DefaultDrivers::CODEX, $body);

                $this->assertSame('deny', $stdout['hookSpecificOutput']['permissionDecision']);
            }));
    }

    public function test_a_call_to_one_of_codexs_own_subagent_tools_is_refused_before_the_stack(): void
    {
        $body = (string) json_encode([
            'session_id' => 'session-redacted',
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'collaboration.spawn_agent',
            'tool_input' => [],
        ]);

        $reply = $this->hook(DefaultDrivers::CODEX, $body)->assertOk();

        $this->assertStringContainsString(self::OWN_SUBAGENTS_RULE, $reply->json('stdout'));
        $this->assertSame(0, HookCall::query()->authorizedFor($this->target())->count());
    }
}
