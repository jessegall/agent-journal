<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\MemoryApi;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryRootState;
use PhpOption\None;

#[StateTest(MemoryRootState::class)]
final class MemoryRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_55_FULL = '55% full';

    public function test_a_session_start_shows_the_heaviest_memories_first_and_stops_at_the_limit(): void
    {
        $agent = $this->agent();
        $light = $this->remember($agent, 'Light one.', 2);
        $heavy = $this->remember($agent, 'Heavy one.', 8);
        $tie = $this->remember($agent, 'Tie one.', 2);

        $this->remember($agent, 'Dropped.', 0);

        $lines = $this->hook($agent, 'SessionStart')->context;

        $expected = "Memory {$heavy->number} (weight 8): Heavy one.\nMemory {$light->number} (weight 2): Light one.\nMemory {$tie->number} (weight 2): Tie one.\nMemory ";

        $this->assertStringStartsWith($expected, $lines);
        $this->assertSame(4, substr_count($lines, 'Memory '));
    }

    public function test_the_injected_limit_caps_the_lines(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'First.', 5);
        $this->remember($agent, 'Second.', 4);
        $this->remember($agent, 'Third.', 3);

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::SESSION_START_MEMORY_LIMIT, 2));

        $lines = $this->hook($agent, 'SessionStart')->context;

        $this->assertSame(2, substr_count($lines, 'Memory '));
    }

    public function test_a_stop_after_enough_work_is_refused_once_and_the_next_passes(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 10);

        $first = $this->hook($agent, 'Stop');
        $second = $this->hook($agent, 'Stop');

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertTrue($first->reason->isDefined());
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_stop_before_enough_work_passes(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 9);

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_making_a_memory_starts_the_count_again(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 10);

        $this->remember($agent, 'Keep the diff small.', 5);

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_weighing_a_memory_starts_the_count_again(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Keep the diff small.', 5);

        $this->useTools($agent, 10);

        $this->asActor($agent, fn () => $this->dispatch(new WeighMemoriesCommand([$memory->id], WeighMemoriesData::from(['weights' => [$memory->number => 6]]))));

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_another_actor_s_memory_does_not_reset_the_count(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 10);

        $this->remember($this->agent(), 'Keep the diff small.', 5);

        $this->assertSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_a_session_start_after_a_compaction_fades_the_memories_and_leaves_out_those_that_go(): void
    {
        $agent = $this->agent();
        $text = 'Keep the diff small.';
        $kept = $this->remember($agent, $text, 3);
        $gone = $this->remember($agent, 'An old detail.', 0);

        $lines = $this->hook($agent, 'SessionStart', ['source' => 'compact'])->context;

        $expected = __('memory.states.root.line_of', [
            'number' => $kept->number,
            'weight' => 3,
            'memory' => $text,
        ]);

        $this->assertSame($expected, $lines);

        $store = $this->domain(MemoryApi::class);

        $this->assertSame(2, $store->findOrFail($kept->id)->weight);
        $this->assertSame(MemoryStatus::Faded, $store->findOrFail($gone->id)->status);
    }

    public function test_a_context_mark_requests_once_to_weigh_and_holds_the_stop_until_every_memory_is_weighed(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Keep the diff small.', 5);

        $requested = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55])->context;
        $requestedAgain = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 56])->context;
        $held = $this->hook($agent, 'Stop')->decision;
        $passedOnce = $this->hook($agent, 'Stop', ['stop_hook_active' => true])->decision;

        $this->asActor($agent, fn () => $this->dispatch(new WeighMemoriesCommand([$memory->id], WeighMemoriesData::from(['weights' => [$memory->number => 4]]))));

        $afterWeighing = $this->hook($agent, 'Stop')->decision;

        $this->assertStringContainsString(self::SAMPLE_55_FULL, $requested);
        $this->assertSame('', $requestedAgain);
        $this->assertSame(HookDecision::Deny, $held);
        $this->assertNotSame(HookDecision::Deny, $passedOnce);
        $this->assertNotSame(HookDecision::Deny, $afterWeighing);
    }

    public function test_weighing_only_some_active_memories_keeps_the_hold_until_the_rest_are_weighed(): void
    {
        $agent = $this->agent();
        $first = $this->remember($agent, 'First one.', 5);
        $second = $this->remember($agent, 'Second one.', 5);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->asActor($agent, fn () => $this->dispatch(new WeighMemoriesCommand([$first->id], WeighMemoriesData::from(['weights' => [$first->number => 4]]))));

        $afterPartial = $this->hook($agent, 'Stop')->decision;

        $this->asActor($agent, fn () => $this->dispatch(new WeighMemoriesCommand([$second->id], WeighMemoriesData::from(['weights' => [$second->number => 4]]))));

        $afterRest = $this->hook($agent, 'Stop')->decision;

        $this->assertSame(HookDecision::Deny, $afterPartial);
        $this->assertNotSame(HookDecision::Deny, $afterRest);
    }

    /**
     * @return Actor
     */
    private function agent(): Actor
    {
        $this->actor();

        return $this->agentActor();
    }

    /**
     * @param  Actor  $agent
     * @param  string  $text
     * @param  int  $weight
     * @return MemoryResource
     */
    private function remember(Actor $agent, string $text, int $weight): MemoryResource
    {
        return $this->asActor($agent, fn () => $this->domain(MemoryApi::class)->create(CreateMemoryData::from([
            'text' => $text,
            'weight' => $weight,
        ])));
    }

    /**
     * @param  Actor  $agent
     * @param  int  $count
     * @return void
     */
    private function useTools(Actor $agent, int $count): void
    {
        for ($use = 0; $use < $count; $use++) {
            $this->hook($agent, 'PostToolUse');
        }
    }

    /**
     * @param  Actor  $agent
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function hook(Actor $agent, string $event, array $payload = []): HookResponse
    {
        $call = new HookCall($event, 'Bash', None::create(), $payload, ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call));
    }
}
