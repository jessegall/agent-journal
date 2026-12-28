<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\StartedAgentStepShown;
use Domain\Chat\Listeners\ShowStartedAgentStep;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowStartedAgentStep::class)]
final class ShowStartedAgentStepTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use SeedsToolCalls;

    public function test_each_step_of_a_child_sends_its_words_to_its_owner_without_what_the_tool_was_given(): void
    {
        $owner = $this->actor();
        [, $child, $inboxId] = $this->assignedFamily();
        $runId = $this->startChatRun($child, $inboxId);

        Event::fake([StartedAgentStepShown::class]);

        $this->useTool($runId, 'Read', ToolType::Read, '/secret/plan.md');
        $this->finishTool($runId, 'call-1', ['command' => 'cat plan.md'], []);

        $thinking = __('chat.agent_bar.thinking_label');
        $lines = [__('chat.pages.started_agents.now.read'), __('chat.pages.started_agents.now.shell'), $thinking];

        $userIds = Event::dispatched(StartedAgentStepShown::class)->map(
            static fn (array $sent): string => $sent[0]->userId,
        );

        $this->assertSame([$owner->actorId()], $userIds->unique()->values()->all());
        $this->assertSame($lines, $this->sent()->pluck('line')->all());
        $this->assertSame([false, false, true], $this->sent()->pluck('isThinking')->all());
        $this->assertSame([$child->id], $this->sent()->pluck('agentId')->unique()->all());
        $this->assertSame($this->sent()->pluck('step')->sort()->values()->all(), $this->sent()->pluck('step')->all());
        $this->assertStringNotContainsString('plan', (string) json_encode($this->sent()));
    }

    public function test_a_child_whose_tool_was_refused_thinks_again(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $runId = $this->startChatRun($child, $inboxId);

        Event::fake([StartedAgentStepShown::class]);

        $this->useTool($runId, 'Write', ToolType::Write, decision: HookDecision::Deny);

        $this->assertSame([__('chat.agent_bar.thinking_label')], $this->sent()->pluck('line')->all());
        $this->assertSame([true], $this->sent()->pluck('isThinking')->all());
    }

    public function test_a_step_of_an_agent_nobody_started_is_sent_to_nobody(): void
    {
        [$parent, , $inboxId] = $this->assignedFamily();
        $runId = $this->startChatRun($parent, $inboxId);

        Event::fake([StartedAgentStepShown::class]);

        $this->useTool($runId, 'Read', ToolType::Read);

        Event::assertNotDispatched(StartedAgentStepShown::class);
    }

    public function test_a_step_of_an_agent_nobody_started_reads_no_account(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $listener = $this->app->make(ShowStartedAgentStep::class);

        $this->assertSame([], $this->queriesOn('accounts', fn () => $listener->handle($this->stepOf($parent))));
        $this->assertNotSame([], $this->queriesOn('accounts', fn () => $listener->handle($this->stepOf($child))));
    }

    public function test_only_the_first_step_of_an_agent_looks_whether_another_one_started_it(): void
    {
        Event::fake([StartedAgentStepShown::class]);

        $listener = $this->app->make(ShowStartedAgentStep::class);

        [$parent, $child] = $this->assignedFamily();

        foreach ([$parent, $child] as $agent) {
            $show = fn () => $listener->handle($this->stepOf($agent));

            $this->assertCount(1, $this->queriesOn('agents', $show));
            $this->assertSame([], $this->queriesOn('agents', $show));
        }

        Event::assertDispatchedTimes(StartedAgentStepShown::class, 2);
    }

    /**
     * The agent's request to read a file.
     */
    private function stepOf(Actor $agent): HookCalled
    {
        return new HookCalled(
            'run',
            $agent->actorId(),
            'inbox:7',
            'PreToolUse',
            hookId: '01M9MCQ7XKAE84GJKJ86Z3DTE1',
            decision: HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
            toolName: new Some('Read'),
            toolType: new Some(ToolType::Read),
        );
    }

    /**
     * What each broadcast carried, in the order they were sent.
     *
     * @return Collection<int, array<string, string>>
     */
    private function sent(): Collection
    {
        return Event::dispatched(StartedAgentStepShown::class)
            ->map(static fn (array $sent): array => $sent[0]->broadcastWith())
            ->values();
    }
}
