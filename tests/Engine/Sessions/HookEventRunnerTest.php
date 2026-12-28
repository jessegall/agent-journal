<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\HookWait;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\HookEventLock;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\PlayedAgent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(HookEventRunner::class)]
final class HookEventRunnerTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_a_request_of_the_agent_comes_after_the_tools_it_used_before(): void
    {
        $run = $this->openRun();

        $this->addTools($run, 2);
        $this->sendPrompt($run);

        $this->assertDatabaseEmpty('hook_events');

        $this->assertSame(
            [HookType::ToolRequested->value, HookType::ToolFinished->value, HookType::PromptSubmitted->value],
            $this->recordedOf($run),
        );
    }

    public function test_a_request_goes_on_at_once_while_a_worker_handles_the_hooks(): void
    {
        $run = $this->openRun();
        $events = $this->app->make(HookEventRunner::class);
        $worker = new HookEventLock(DB::connectUsing('worker', DB::connection()->getConfig()));

        $this->addTools($run, 2);

        $this->assertTrue($worker->hasTaken($run->actor_id));

        $events->handleWaiting($run->actor_id);

        $this->assertDatabaseCount('hook_events', 2);

        $worker->release($run->actor_id);

        $events->handleWaiting($run->actor_id);

        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_how_long_the_agent_waited_goes_to_the_sums_of_the_hour(): void
    {
        $run = $this->openRun();
        $wait = new HookWait(cameAt: CarbonImmutable::now()->getTimestampMs(), milliseconds: 7);
        $payload = new PlayedAgent($run->id, 7)->nextHook();

        $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral(), wait: new Some($wait));

        $this->app->make(HookEventLog::class)->add($run->actor_id, $event);
        $this->app->make(HookEventRunner::class)->run($run->actor_id);

        $this->assertDatabaseHas('hook_hours', [
            'hook_type' => 'PreToolUse',
            'tool_type' => 'shell',
            'hooks' => 1,
            'replied_ms' => 7,
        ]);
    }

    public function test_the_states_read_their_agent_once_for_all_hooks_of_a_batch(): void
    {
        $run = $this->openRun();
        $events = $this->app->make(HookEventRunner::class);

        // What is made once for each program that runs is made here.
        $this->addTools($run, 2);

        $events->run($run->actor_id);

        $this->addTools($run, 12);

        $queries = $this->queriesOn('agents', static fn () => $events->run($run->actor_id));

        // One in the walk and one after it at most; what the chat reads for each step it shows is apart.
        $this->assertLessThan(3, count(preg_grep('/"actor_id" = \? limit 1/', $queries)));
    }

    public function test_the_hooks_of_each_run_are_handled_inside_that_run(): void
    {
        $first = $this->openRun();
        $second = $this->openAnotherRunOf($first);

        $this->addTools($first, 2);
        $this->addTools($second, 1);

        $seen = [];

        Event::listen(function (HookCalled $called) use (&$seen): void {
            $entered = $this->currentRunId()->getOrElse('none');

            $seen[] = [$called->runId, $entered];
        });

        $events = $this->app->make(HookEventRunner::class);

        $events->handleWaiting($first->actor_id);
        $events->handleWaiting($first->actor_id);

        $this->assertSame(
            [[$first->id, $first->id], [$first->id, $first->id], [$second->id, $second->id]],
            $seen,
        );

        $this->assertTrue($this->currentRunId()->isEmpty());
    }

    /**
     * A second run of the same agent, with a program that signs in with another word.
     */
    private function openAnotherRunOf(DriverRun $run): DriverRun
    {
        $command = new CreateDriverRunCommand(
            $run->actor_id,
            'chat',
            DriverRun::hashOf('second'),
            $run->driver,
            workingFolder: new None(),
        );

        return DriverRun::query()->findOrFail($this->dispatch($command)->id);
    }

    /**
     * The id of the run that is entered now, for its own actor.
     *
     * @return Option<string>
     */
    private function currentRunId(): Option
    {
        return $this->app->make(CurrentRun::class)->origin()->map(static fn (RunOrigin $origin): string => $origin->runId);
    }

    /**
     * The run of an agent whose program signs in with the word token.
     */
    #[WritesRecords('the token of a run, which the journal gives to its program alone')]
    private function openRun(): DriverRun
    {
        $this->app->make(AgentCrowd::class)->gather(1, seed: 1);

        $run = DriverRun::query()->sole();

        DriverRun::query()->whereKey($run->id)->update(['token_hash' => DriverRun::hashOf('token')]);

        return $run;
    }

    /**
     * Adds so many hooks of an agent at work to those that wait.
     */
    private function addTools(DriverRun $run, int $count): void
    {
        $agent = new PlayedAgent($run->id, 7);

        for ($number = 1; $number <= $count; $number++) {
            $payload = $agent->nextHook();
            $segments = [];

            if ($payload['hook_event_name'] === HookType::ToolRequested->value && $payload['tool_name'] === 'Bash') {
                $segments[] = WrappedSegmentData::from([
                    'id' => (string) Str::ulid(),
                    'text' => $payload['tool_input']['command'],
                ]);
            }

            $event = new HookEvent(
                (string) Str::ulid(),
                $run->id,
                $payload,
                HookResponse::neutral(),
                segments: $segments,
            );

            $this->app->make(HookEventLog::class)->add($run->actor_id, $event);
        }
    }

    /**
     * Sends a prompt of the agent the way its program does.
     */
    private function sendPrompt(DriverRun $run): void
    {
        $prompt = new PlayedAgent('token', 7)->opening()[1];

        $this->withHeader('Authorization', 'Bearer token')
            ->postJson("/hooks/{$run->providerKey()}", $prompt)
            ->assertOk();
    }

    /**
     * The hooks that were recorded, in their order.
     *
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function recordedOf(DriverRun $run): array
    {
        return $run->allHookCalls()->sortBy('number')
            ->map(static fn (DriverRunHookCall $call): string => $call->event)
            ->values()
            ->all();
    }
}
