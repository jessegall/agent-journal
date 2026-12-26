<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\HookWait;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\ToolCardReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\PlayedAgent;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HookEventRunner::class)]
final class HookEventRunnerTest extends EngineTestCase
{
    public function test_a_request_of_the_agent_comes_after_the_tools_it_used_before(): void
    {
        $this->dispatch(new UpdateSettingCommand(ToolCardReader::SETTING, true));

        $run = $this->openRun();

        $this->addTools($run, 2);
        $this->sendPrompt($run);

        $this->assertDatabaseEmpty('hook_events');

        $this->assertSame(
            [HookType::ToolRequested->value, HookType::ToolFinished->value, HookType::PromptSubmitted->value],
            $this->recordedOf($run),
        );
    }

    public function test_nothing_is_looked_for_while_no_hook_ever_waits(): void
    {
        $run = $this->openRun();

        $this->addTools($run, 2);
        $this->sendPrompt($run);

        $this->assertDatabaseCount('hook_events', 2);
        $this->assertSame([HookType::PromptSubmitted->value], $this->recordedOf($run));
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

    /**
     * The run of an agent whose program signs in with the word token.
     */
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
            $event = new HookEvent((string) Str::ulid(), $run->id, $agent->nextHook(), HookResponse::neutral());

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
