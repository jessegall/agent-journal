<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Hooks\HookController;

#[Tests(HookController::class)]
final class HookControllerTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_recorded_tool_call_is_heard_and_answered_neutrally(): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->actor()->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', self::TOKEN));
        $this->recordEvents();

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))
            ->assertOk()
            ->assertExactJson(['stdout' => '', 'stderr' => '', 'exitCode' => 0]);

        $this->assertRaised(HookCalled::class, fn (HookCalled $call) => $call->event === 'PreToolUse' && $call->toolName === 'Bash');
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken('no-such-run')->postJson('/hooks/claude', $this->recorded('stop'))->assertUnauthorized();
    }

    /**
     * @return array<string, mixed>
     */
    private function recorded(string $moment): array
    {
        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')), true);

        return $recording['payloads'][$moment];
    }
}
