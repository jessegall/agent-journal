<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsToolCaller;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDelegation;
use Tests\Support\SeedsHookEvents;

#[TestSubject(ActAsToolCaller::class)]
final class ActAsToolCallerTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsHookEvents;

    /**
     * What each provider names the tool of the journal by, and the request that belongs to a call of it.
     */
    private const array META = ['claude' => 'claudecode/toolUseId', 'codex' => 'callId'];

    /**
     * The tool the recorded children use, which the journal has none of.
     */
    private const string RECORDED_TOOL = 'mcp__probe__note';

    #[TestWith(['claude', ['child-2', 'child-1', 'child-3']])]
    #[TestWith(['codex', ['thread-2', 'thread-3', 'thread-4']])]
    public function test_siblings_and_a_nested_child_each_act_as_themselves_and_know_who_started_them(
        string $provider,
        array $callers,
    ): void {
        $this->actor();
        $host = $this->host();
        $runId = $this->runOf($host->actorId, $provider);
        $names = [];

        $recorded = RecordedDelegation::named($provider, 'siblings and nested children');

        foreach ($recorded->eventsUntilRequest(3) as $event) {
            foreach ($event as $kind => $sent) {
                $response = $kind === 'hook'
                    ? $this->hook($provider, $sent)->assertJsonPath('exitCode', 0)
                    : $this->useTool($provider, $sent['_meta'][self::META[$provider]]);

                if ($kind === 'hook' && $sent['hook_event_name'] === 'SessionStart') {
                    $this->hook($provider, [...$sent, ...$this->readOverviewHook()]);
                }

                if ($kind === 'mcp') {
                    $names[] = $this->nameReadIn($response);
                }
            }
        }

        $children = Agent::query()->findOrFail($host->id)->allChildren();
        $expected = array_map(fn (string $caller): string => $this->childNamed($caller)->name, $callers);

        $this->assertSame($expected, $names);
        $this->assertCount(2, $children);
        $this->assertContains($this->childNamed($callers[2])->parent_id->get(), $children->pluck('id')->all());
        $this->assertCount(3, DriverRun::query()->where('host_run_id', $runId)->get());

        $this->hook($provider, $this->toolHook('call-root', 'PreToolUse'));

        $this->assertSame($host->name, $this->nameReadIn($this->useTool($provider, 'call-root')));
    }

    #[TestWith(['claude', Claude\RelayDriver::class, 'haiku', 'claude-opus-5-5', 'opus'])]
    #[TestWith(['codex', Codex\RelayDriver::class, 'gpt-6-luna', 'gpt-6.2-sol', 'gpt-6.2-sol'])]
    public function test_the_first_tool_of_a_child_that_runs_on_other_settings_than_its_host_is_let_through(
        string $provider,
        string $driver,
        string $hostModel,
        string $reported,
        string $model,
    ): void {
        $this->actor();
        $settings = CreateAgentData::new(driver: $driver, model: $hostModel, effort: 'low');
        $host = $this->dispatch(new CreateAgentCommand($this->hostOn($provider)->accountId, $settings));
        $this->runOf($host->actorId, $provider);

        $this->hook($provider, $this->childHook('SubagentStart'));

        $report = ['journal_model' => $reported, 'journal_effort' => 'high'];

        $call = $this->childHook('PreToolUse', [...$this->toolHook('call-1', 'PreToolUse'), ...$report]);

        $this->hook($provider, $call)->assertJsonPath('exitCode', 0);

        $child = Agent::query()->findOrFail($host->id)->allChildren()->sole();

        $this->assertSame([$model, 'high'], [$child->model->key(), $child->effort->key()]);
    }

    public function test_a_call_nobody_can_be_proved_to_have_made_does_nothing_while_a_child_works(): void
    {
        $this->actor();
        $host = $this->host();
        $this->runOf($host->actorId, 'claude');

        $this->assertSame($host->name, $this->nameReadIn($this->useTool('claude', 'call-unknown')));

        $this->hook('claude', $this->childHook('SubagentStart'));

        foreach (['call-unknown', null] as $callId) {
            $this->assertUnknownCaller($this->useTool('claude', $callId));
        }
    }

    public function test_a_call_counts_once_and_only_for_the_tool_the_journal_let_through(): void
    {
        $this->actor();
        $this->runOf($this->host()->actorId, 'claude');

        $this->hook('claude', $this->childHook('SubagentStart'));
        $this->hook('claude', $this->childHook('PreToolUse', $this->toolHook('call-1', 'PreToolUse')));

        $this->assertUnknownCaller($this->useTool('claude', 'call-1', 'tasks_index'));
        $this->useTool('claude', 'call-1')->assertJsonPath('result.isError', false);

        $this->hook('claude', $this->childHook('PostToolUse', $this->toolHook('call-1', 'PostToolUse')));
        $this->hook('claude', $this->childHook('SubagentStop'));

        $this->assertUnknownCaller($this->useTool('claude', 'call-1'));
    }

    public function test_a_call_that_is_written_down_while_its_request_is_looked_up_still_counts(): void
    {
        $this->actor();
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $call = new HookCall(
            HookType::ToolRequested->value,
            ['tool_use_id' => 'call-1'],
            ToolType::Journal,
            toolName: new Some('mcp__journal__messages_index'),
        );

        $isWritten = false;

        DB::listen(function (QueryExecuted $query) use (&$isWritten, $runId, $call): void {
            if (! $isWritten && str_contains($query->sql, '"driver_call_id" in')) {
                $isWritten = true;

                $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
            }
        });

        $this->useTool('claude', 'call-1')->assertJsonPath('result.isError', false);

        $this->assertTrue($isWritten);
    }

    public function test_a_call_stays_known_while_its_hook_is_handled_and_a_child_works(): void
    {
        $this->actor();
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');
        $this->hook('claude', $this->childHook('SubagentStart'));
        $payload = [...$this->toolHook('call-1', 'PreToolUse'), 'tool_name' => 'mcp__journal__messages_index'];
        $waiting = new HookEvent((string) Str::ulid(), $runId, $payload, HookResponse::neutral());
        $this->seedHookEvent($host->actorId, $waiting);

        $known = [];

        Event::listen(TransactionCommitted::class, function () use (&$known, $runId): void {
            $run = DriverRun::query()->findOrFail($runId);
            $meta = [self::META['claude'] => 'call-1'];

            $known[] = $this->app->make(CallerResolver::class)->runOfRequest($run, 'messages_index', $meta)->isDefined();
        });

        $this->dispatch(new HandleHookEventsCommand($host->actorId));

        $this->assertNotEmpty($known);
        $this->assertNotContains(false, $known);
        $this->assertSame($host->name, $this->nameReadIn($this->useTool('claude', 'call-1')));
    }

    public function test_a_child_that_was_deleted_may_use_no_tool(): void
    {
        $this->actor();
        $host = $this->host();
        $this->runOf($host->actorId, 'claude');

        $this->hook('claude', $this->childHook('SubagentStart'));
        $this->hook('claude', $this->childHook('SubagentStop'));

        $child = Agent::query()->findOrFail($host->id)->allChildren()->sole();
        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new(true)));

        $this->hook('claude', $this->childHook('PreToolUse', $this->toolHook('call-1', 'PreToolUse')))
            ->assertSee(__('core.hook_controller.unknown_started_agent'));
        $this->assertUnknownCaller($this->useTool('claude', 'call-1'));
    }

    /**
     * Sends the hook call the way the hook script does, for a run of the provider's driver.
     *
     * @param  string  $provider
     * @param  array<string, mixed>  $payload
     * @return TestResponse
     */
    private function hook(string $provider, array $payload): TestResponse
    {
        if (($payload['tool_name'] ?? '') === self::RECORDED_TOOL) {
            $payload['tool_name'] = 'mcp__journal__messages_index';
        }

        return $this->withToken($this->tokenOf($provider))->postJson("/hooks/{$provider}", $payload)->assertOk();
    }

    /**
     * Uses the tool the way the provider does, with the id of the call beside it when there is one.
     */
    private function useTool(string $provider, string|null $callId, string $tool = 'messages_index'): TestResponse
    {
        $meta = $callId === null ? [] : ['_meta' => [self::META[$provider] => $callId]];

        return $this->withToken($this->tokenOf($provider))->postJson('/agent/mcp/v1', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => [], ...$meta],
        ])->assertOk();
    }

    /**
     * A hook call about the tool that reads the overview.
     *
     * @param  string  $callId
     * @param  string  $event
     * @return array<string, mixed>
     */
    private function toolHook(string $callId, string $event): array
    {
        return [
            'hook_event_name' => $event,
            'session_id' => 'session-1',
            'tool_name' => self::RECORDED_TOOL,
            'tool_use_id' => $callId,
            'tool_input' => [],
        ];
    }

    /**
     * The hook call after an agent read its overview, which lets it use its tools.
     *
     * @return array<string, mixed>
     */
    private function readOverviewHook(): array
    {
        return [...$this->toolHook('call-overview', 'PostToolUse'), 'tool_name' => 'mcp__journal__overview_read'];
    }

    /**
     * A hook call about the child agent.
     *
     * @param  string  $event
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function childHook(string $event, array $fields = []): array
    {
        return [
            ...$fields,
            'hook_event_name' => $event,
            'session_id' => 'session-1',
            'agent_id' => 'child-1',
            'agent_type' => 'general-purpose',
        ];
    }

    /**
     * The name of the agent the request that read the overview acted as.
     */
    private function nameReadIn(TestResponse $response): string
    {
        $response->assertJsonPath('result.isError', false);

        $actorId = $this->app->make(CurrentActor::class)->actor()->actorId();

        return Agent::query()->forActorId($actorId)->sole()->name;
    }

    /**
     * The native child of any agent whose driver gave it the id.
     */
    private function childNamed(string $occurrence): Agent
    {
        return Agent::query()->whereHas(
            'nativeOccurrence',
            static fn ($found) => $found->where('occurrence', $occurrence),
        )->sole();
    }

    /**
     * Asserts that the tool did nothing, as nobody knows whose call it was.
     */
    private function assertUnknownCaller(TestResponse $response): void
    {
        $response->assertJsonPath('result.isError', true)->assertSee(__('core.act_as_tool_caller.unknown_caller'));
    }
}
