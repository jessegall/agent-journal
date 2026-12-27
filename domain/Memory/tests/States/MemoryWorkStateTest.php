<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\States\MemoryWorkState;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryWorkState::class)]
final class MemoryWorkStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMemories;

    public function test_a_stop_after_enough_work_is_refused_once_and_the_next_passes(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 40);

        $first = $this->hook($agent, 'Stop');
        $second = $this->hook($agent, 'Stop');

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertTrue($first->reason->isDefined());
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_stop_before_enough_work_passes(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 39);

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_making_a_memory_starts_the_count_again(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 40);

        $this->remember($agent, 'Keep the diff small.', 5);

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_changing_a_memory_starts_the_count_again(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Keep the diff small.', 5);

        $this->useTools($agent, 40);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(text: 'Keep every diff small.')),
            ),
        );

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_weighing_a_memory_starts_the_count_again(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Keep the diff small.', 5);

        $this->useTools($agent, 40);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new WeighMemoriesCommand([$memory->id], WeighMemoriesData::new([$memory->id => 6])),
            ),
        );

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_another_actor_s_memory_does_not_reset_the_count(): void
    {
        $agent = $this->agent();

        $this->useTools($agent, 40);

        $this->remember($this->agent(), 'Keep the diff small.', 5);

        $this->assertSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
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
}
