<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Bus\LeftMessageSender;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Enums\HookType;
use Closure;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReceiveHookCallCommand::class)]
final class ReceiveHookCallTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * Whether the recording of a call breaks off.
     */
    private bool $isCutOff = false;

    public function test_a_hook_call_gets_the_states_response_and_is_recorded_on_its_run(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $run = $this->dispatch(new CreateDriverRunCommand($agent->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf('a-token'), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $call = HookCall::ofHookType(HookType::SessionStarted);

        $response = $this->dispatch(new ReceiveHookCallCommand($run->id, $call));

        $this->assertInstanceOf(HookResponse::class, $response);

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'driver_run_id' => $run->id,
            'event' => HookType::SessionStarted->value,
        ]);
    }

    public function test_a_call_sent_again_gets_its_first_answer_and_a_failed_one_leaves_nothing(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );
        $call = HookCall::ofHookType(HookType::PromptSubmitted);
        $receive = static fn (string $key): ReceiveHookCallCommand => new ReceiveHookCallCommand(
            $run->id,
            $call,
            new Some(HookRequest::of($key, 'the prompt')),
        );

        try {
            $this->dispatch($receive(str_repeat('too long', 20)));
            $this->fail('A call whose answer cannot be kept went through.');
        } catch (QueryException) {
            $this->assertDatabaseCount('driver_run_hook_calls', 0);
        }

        $first = $this->dispatch($receive('call-1'));
        $again = $this->dispatch($receive('call-1'));

        $this->assertFalse($first->isRepeated);
        $this->assertTrue($again->isRepeated);
        $this->assertSame($first->decision, $again->decision);
        $this->assertTrue($again->context->isSameAs($first->context));
        $this->assertDatabaseCount('driver_run_hook_calls', 1);
    }

    public function test_a_call_is_recorded_after_its_answer_was_committed(): void
    {
        $runId = $this->startRun();
        $steps = [];

        Event::listen(TransactionCommitted::class, static function () use (&$steps): void {
            $steps[] = 'committed';
        });
        DriverRunHookCall::creating(static function () use (&$steps): void {
            $steps[] = 'recording with '.DB::table('hook_receipts')->count().' kept';
        });

        $this->receiveShell($runId, 'one', HookType::ToolRequested);

        $this->assertSame(['committed', 'recording with 1 kept', 'committed'], array_slice($steps, 0, 3));
    }

    public function test_calls_are_recorded_in_the_order_they_came(): void
    {
        $runId = $this->startRun();

        $this->receiveShell($runId, 'one', HookType::ToolRequested);
        $this->receiveShell($runId, 'two', HookType::ToolRequested);
        $this->receiveShell($runId, 'one', HookType::ToolFinished);

        $this->assertSame(['PreToolUse one', 'PreToolUse two', 'PostToolUse one'], $this->recordedCalls($runId));
    }

    public function test_a_call_cut_off_before_it_was_recorded_is_recorded_once_after_a_minute(): void
    {
        $runId = $this->startRun();

        $response = $this->receiveCutOff($runId, 'one');

        $this->assertFalse($response->isRepeated);
        $this->assertSame([], $this->recordedCalls($runId));

        $this->travel(2)->minutes();

        $this->app->call($this->app->make(LeftMessageSender::class)(...));
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(['PreToolUse one'], $this->recordedCalls($runId));
        $this->assertSame(1, Process::query()->count());
        $this->assertDatabaseCount('bus_outbox', 0);
    }

    public function test_a_call_cut_off_before_it_was_recorded_is_recorded_at_once_when_it_is_sent_again(): void
    {
        $runId = $this->startRun();

        $this->receiveCutOff($runId, 'one');

        $again = $this->receiveShell($runId, 'one', HookType::ToolRequested);

        $this->assertTrue($again->isRepeated);
        $this->assertSame(['PreToolUse one'], $this->recordedCalls($runId));

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertDatabaseCount('driver_run_hook_calls', 1);
        $this->assertSame(1, Process::query()->count());
        $this->assertDatabaseCount('bus_outbox', 0);
    }

    /**
     * Eight calls side by side each wait for this work of the seven before them, the card for the next tool
     * included.
     */
    #[TestWith([HookType::ToolRequested, 15])]
    #[TestWith([HookType::ToolFinished, 15])]
    public function test_the_other_calls_of_the_agent_wait_for_few_queries_and_at_most_one_read_of_it(
        HookType $type,
        int $most,
    ): void {
        $runId = $this->startRun();

        $this->receiveShell($runId, 'first', $type);

        $queries = $this->queriesUnderLock(fn (): HookResponse => $this->receiveShell($runId, 'second', $type));
        $agentReads = array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'select * from "agents"'));

        $this->assertLessThanOrEqual($most, count($queries), implode("\n", $queries));
        $this->assertLessThanOrEqual(1, count($agentReads), implode("\n", $agentReads));
    }

    public function test_an_answer_no_hook_asks_for_any_more_is_let_go_after_an_hour(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();
        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );

        foreach (['long ago', 'just now'] as $key) {
            $call = HookCall::ofHookType(HookType::PromptSubmitted);

            $this->dispatch(new ReceiveHookCallCommand($run->id, $call, new Some(HookRequest::of($key, 'the prompt'))));

            $this->travel(40)->minutes();
        }

        $this->app->make(HookReceiptLog::class)->deleteOld();

        $this->assertSame(['just now'], DB::table('hook_receipts')->pluck('request_key')->all());
    }

    /**
     * The id of an open run of an agent.
     */
    private function startRun(): string
    {
        $this->actor();

        return $this->dispatch(
            new CreateDriverRunCommand(
                $this->agentActor()->actorId(),
                'chat',
                DriverRun::hashOf('a-token'),
                StreamJsonDriver::class,
            ),
        )->id;
    }

    /**
     * Sends the call of a shell tool as the hook script does, under a name of its own.
     */
    private function receiveShell(string $runId, string $tool, HookType $type): HookResponse
    {
        $call = new HookCall(
            $type->value,
            ['tool_use_id' => $tool],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested($tool, "echo {$tool}")),
            toolSummary: new Some($tool),
        );

        $request = HookRequest::of("{$type->value} {$tool}", $tool);

        return $this->dispatch(new ReceiveHookCallCommand($runId, $call, new Some($request)));
    }

    /**
     * Sends the request of a shell tool whose recording breaks off after its answer was kept.
     */
    private function receiveCutOff(string $runId, string $tool): HookResponse
    {
        $this->isCutOff = true;

        DriverRunHookCall::creating(function (): void {
            if ($this->isCutOff) {
                throw new RuntimeException('The connection is gone.');
            }
        });

        try {
            return $this->receiveShell($runId, $tool, HookType::ToolRequested);
        } finally {
            $this->isCutOff = false;
        }
    }

    /**
     * The recorded calls of the run in order, each by its event and what its tool did.
     *
     * @return list<string>
     */
    private function recordedCalls(string $runId): array
    {
        return DriverRun::query()->findOrFail($runId)->allHookCalls()->sortBy('number')
            ->map(static fn (DriverRunHookCall $call): string => "{$call->event} {$call->detail->getOrElse('')}")
            ->values()
            ->all();
    }

    /**
     * The queries a call makes from the lock of its agent to the commit that frees it.
     *
     * @param  Closure(): HookResponse  $receive
     * @return list<string>
     */
    private function queriesUnderLock(Closure $receive): array
    {
        $queries = [];
        $isLocked = false;
        $isCommitted = false;

        Event::listen(QueryExecuted::class, static function (QueryExecuted $query) use (&$queries, &$isLocked, &$isCommitted): void {
            if ($isLocked && ! $isCommitted) {
                $queries[] = $query->sql;
            }

            $isLocked = $isLocked || str_contains($query->sql, 'advisory_xact_lock');
        });
        Event::listen(TransactionCommitted::class, static function () use (&$isCommitted, &$isLocked): void {
            $isCommitted = $isCommitted || $isLocked;
        });

        $receive();

        return $queries;
    }
}
