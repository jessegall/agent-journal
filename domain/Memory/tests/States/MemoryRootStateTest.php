<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\MemoryStore;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryRootState;
use PhpOption\None;

#[Tests(MemoryRootState::class)]
final class MemoryRootStateTest extends EngineTestCase
{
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
        $this->dispatch(new UpdateSettingCommand($agent->getKey(), MemoryRootState::INJECTED_LIMIT, 2));

        $lines = $this->hook($agent, 'SessionStart')->context;

        $this->assertSame(2, substr_count($lines, 'Memory '));
    }

    public function test_a_stop_after_enough_work_is_denied_once_and_the_next_passes(): void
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

        $this->dispatch(new WeighMemoriesCommand($agent->getKey(), [$memory->id], new WeighMemoriesData([$memory->id => 6])));

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_another_actor_s_memory_does_not_reset_the_count(): void
    {
        $agent = $this->agent();
        $this->useTools($agent, 10);

        $this->remember($this->agent(), 'Keep the diff small.', 5);

        $this->assertSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    private function agent(): KeyedActor
    {
        $this->actor();
        $created = $this->domain(ActorsStore::class)->create(KeyedActor::fresh());

        return new KeyedActor($created->id);
    }

    private function remember(KeyedActor $agent, string $text, int $weight): MemoryResource
    {
        return $this->domain(MemoryStore::class)->create($agent, new CreateMemoryData($text, $weight));
    }

    private function useTools(KeyedActor $agent, int $count): void
    {
        for ($use = 0; $use < $count; $use++) {
            $this->hook($agent, 'PostToolUse');
        }
    }

    private function hook(KeyedActor $agent, string $event): HookAnswer
    {
        $call = new HookCall($event, 'Bash', None::create(), []);

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call));
    }
}
