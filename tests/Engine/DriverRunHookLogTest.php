<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\DriverRunHookLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(DriverRunHookLog::class)]
final class DriverRunHookLogTest extends EngineTestCase
{
    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_run_reads_its_hook_calls_after_a_number_in_their_order(): void
    {
        $runId = $this->startRun(self::TOKEN);

        $this->record($runId, 'SessionStart', ['session_id' => 'fake-session']);
        $this->record($runId, 'UserPromptSubmit', ['prompt' => 'apple']);
        $this->record($runId, 'Stop', ['last_assistant_message' => 'apple']);

        $log = $this->app->make(HookLog::class);
        $all = $log->callsAfter(self::TOKEN, 0);
        $afterFirst = $log->callsAfter(self::TOKEN, 1);

        $this->assertSame([1, 2, 3], array_map(static fn ($call): int => $call->number, $all));

        $this->assertSame([
            'UserPromptSubmit',
            'Stop',
        ], array_map(static fn ($call): string => $call->event, $afterFirst));

        $this->assertSame([], $log->callsAfter(self::TOKEN, 3));
    }

    public function test_a_call_gives_its_closing_words_and_its_provider_session(): void
    {
        $runId = $this->startRun(self::TOKEN);

        $this->record($runId, 'Stop', [
            'session_id' => 'fake-session',
            'last_assistant_message' => 'apple',
        ]);

        $this->record($runId, 'SessionEnd', []);

        [$stop, $end] = $this->app->make(HookLog::class)->callsAfter(self::TOKEN, 0);

        $this->assertSame('apple', $stop->closingWords()->get());
        $this->assertSame('fake-session', $stop->providerSessionId()->get());
        $this->assertEquals(None::create(), $end->closingWords());
        $this->assertEquals(None::create(), $end->providerSessionId());
    }

    public function test_a_run_sees_only_its_calls_and_an_unknown_token_none(): void
    {
        $this->record($this->startRun(self::TOKEN), 'Stop', []);
        $this->record($this->startRun(self::TOKEN.'-other'), 'SessionStart', []);

        $log = $this->app->make(HookLog::class);

        $this->assertSame(['Stop'], array_map(static fn ($call): string => $call->event, $log->callsAfter(self::TOKEN, 0)));
        $this->assertSame([], $log->callsAfter('no-such-run', 0));
    }

    /**
     * Opens a run of the test actor's program and gives its id.
     */
    private function startRun(string $token): string
    {
        return $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf($token), driver: StreamJsonDriver::class, workingFolder: None::create()))->id;
    }

    /**
     * Records a hook call of the run.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function record(string $runId, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
