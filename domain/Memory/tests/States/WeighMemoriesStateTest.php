<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\States\WeighMemoriesState;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WeighMemoriesState::class)]
final class WeighMemoriesStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMemories;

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

    public function test_making_the_last_unweighed_memory_permanent_after_the_mark_ends_the_hold(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Only one.', 5);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $withOneLeft = $this->hook($agent, 'Stop')->decision;

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(status: MemoryStatus::Permanent)),
            ),
        );

        $afterPermanent = $this->hook($agent, 'Stop')->decision;

        $this->assertSame(HookDecision::Deny, $withOneLeft);
        $this->assertNotSame(HookDecision::Deny, $afterPermanent);
    }
}
