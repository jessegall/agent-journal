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
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\States\WeighMemoriesState;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(WeighMemoriesState::class)]
final class WeighMemoriesStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_weighing_only_some_active_memories_keeps_the_hold_until_the_rest_are_weighed(): void
    {
        $agent = $this->agent();
        $first = $this->remember($agent, 'First one.', 5);
        $second = $this->remember($agent, 'Second one.', 5);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new WeighMemoriesCommand([$first->id], WeighMemoriesData::new([$first->id => 4])),
            ),
        );

        $afterPartial = $this->hook($agent, 'Stop')->decision;

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new WeighMemoriesCommand([$second->id], WeighMemoriesData::new([$second->id => 4])),
            ),
        );

        $afterRest = $this->hook($agent, 'Stop')->decision;

        $this->assertSame(HookDecision::Deny, $afterPartial);
        $this->assertNotSame(HookDecision::Deny, $afterRest);
    }

    public function test_deleting_the_last_memory_that_was_not_weighed_ends_the_hold_and_one_of_two_does_not(): void
    {
        $agent = $this->agent();
        $first = $this->remember($agent, 'First one.', 5);
        $second = $this->remember($agent, 'Second one.', 5);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->asActor($agent, fn () => $this->dispatch(new DeleteMemoryCommand($first->id)));

        $withOneLeft = $this->hook($agent, 'Stop')->decision;

        $this->asActor($agent, fn () => $this->dispatch(new DeleteMemoryCommand($second->id)));

        $withNoneLeft = $this->hook($agent, 'Stop')->decision;

        $this->assertSame(HookDecision::Deny, $withOneLeft);
        $this->assertNotSame(HookDecision::Deny, $withNoneLeft);
    }

    public function test_a_permanent_memory_needs_no_weighing(): void
    {
        $agent = $this->agent();
        $weighed = $this->remember($agent, 'First one.', 5);
        $permanent = $this->remember($agent, 'Second one.', 5);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new UpdateMemoryCommand($permanent->id, UpdateMemoryData::new(status: MemoryStatus::Permanent)),
            ),
        );

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new WeighMemoriesCommand([$weighed->id], WeighMemoriesData::new([$weighed->id => 4])),
            ),
        );

        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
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
