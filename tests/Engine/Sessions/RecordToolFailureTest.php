<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordToolFailure\RecordToolFailureCommand;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordToolFailureCommand::class)]
final class RecordToolFailureTest extends EngineTestCase
{
    private const string TOOL = 'mcp__shelf__find_box';

    private const string REASON = 'There is no box with this number.';

    public function test_a_failure_is_written_on_the_request_of_its_call_alone(): void
    {
        $runId = $this->startRun(Codex\AppServerDriver::class);
        $first = $this->hear($runId, Codex\HookProtocol::class, 'PreToolUse', 'call-1');
        $second = $this->hear($runId, Codex\HookProtocol::class, 'PreToolUse', 'call-2');

        $this->dispatch(new RecordToolFailureCommand($runId, new ToolFailure(self::TOOL, 'call-1', self::REASON)));

        $this->assertSame(self::REASON, $this->refusalOf($first));
        $this->assertNull($this->refusalOf($second));
    }

    #[TestWith([Codex\AppServerDriver::class, Codex\HookProtocol::class, true])]
    #[TestWith([Claude\StreamJsonDriver::class, Claude\HookProtocol::class, false])]
    public function test_a_tool_without_an_end_failed_once_a_driver_stops_that_reports_none(
        string $driver,
        string $protocol,
        bool $isFailed,
    ): void {
        $runId = $this->startRun($driver);

        $this->hear($runId, $protocol, 'UserPromptSubmit');

        $ended = $this->hear($runId, $protocol, 'PreToolUse', 'call-1');

        $this->hear($runId, $protocol, 'PostToolUse', 'call-1');

        $open = $this->hear($runId, $protocol, 'PreToolUse', 'call-2');

        $this->hear($runId, $protocol, 'Stop');

        $this->assertNull($this->refusalOf($ended));
        $this->assertSame($isFailed ? __('core.sessions.tool_without_end') : null, $this->refusalOf($open));
    }

    /**
     * Opens a run of the driver and gives its id.
     *
     * @param  class-string  $driver
     * @return string
     */
    private function startRun(string $driver): string
    {
        $tokenHash = DriverRun::hashOf('run-key');

        return $this->dispatch(
            new CreateDriverRunCommand($this->actor()->actorId(), 'chat', $tokenHash, $driver),
        )->id;
    }

    /**
     * Records the hook call the driver sends, about the tool when it names a call, and gives its id.
     *
     * @param  string  $runId
     * @param  class-string<ProviderHookProtocol>  $protocol
     * @param  string  $event
     * @param  string|null  $callId
     * @return string
     */
    private function hear(string $runId, string $protocol, string $event, string|null $callId = null): string
    {
        $tool = $callId === null ? [] : [
            'tool_name' => self::TOOL,
            'tool_use_id' => $callId,
            'tool_input' => ['number' => 7],
        ];

        $call = $this->app->make($protocol)->callOf(['hook_event_name' => $event, 'prompt' => 'Find it.', ...$tool]);

        return $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()))->id;
    }

    /**
     * Why the tool of the request failed; null while nothing says so.
     */
    private function refusalOf(string $requestId): string|null
    {
        return DB::table('driver_run_hook_calls')->where('id', $requestId)->value('refusal');
    }
}
