<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\MemoryWorkState;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(MemoryWorkState::class)]
final class MemoryWorkStateTest extends EngineTestCase
{
    use SeedsAccounts;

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
        return $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: $text, weight: $weight))),
        );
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
        $call = new HookCall(
            $event,
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
