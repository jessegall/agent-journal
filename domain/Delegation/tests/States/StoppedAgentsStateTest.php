<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Delegation\States\StoppedAgentsState;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StoppedAgentsState::class)]
final class StoppedAgentsStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_the_parent_reads_one_line_after_each_count_of_tool_uses(): void
    {
        Queue::fake();
        $settings = $this->app->make(Settings::class);
        $this->assertSame(200, $settings->numberOf(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING));

        // Two hundred hook calls take longer than a test may, so the count is set low.
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 20));

        [$parent, $child, $inboxId, $briefId] = $this->dispatchedFamily();
        $this->report($child, $inboxId, $briefId);

        $this->assertSame([], $this->linesOverToolUses($parent, 19));

        $first = $this->linesOverToolUses($parent, 1);

        $this->assertCount(1, $first);
        $this->assertStringContainsString($child->name(), $first[0]);
        $this->assertStringContainsString(__('agents.prompts.stopped_agent.done_without_report'), $first[0]);

        $this->travel(1)->minutes();

        $this->assertCount(1, $this->linesOverToolUses($parent, 19));
        $this->assertCount(2, $this->linesOverToolUses($parent, 1));
    }

    public function test_a_dismissed_a_kept_a_working_and_a_waiting_child_are_not_named(): void
    {
        Queue::fake();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 3));

        [$parent, $kept, $inboxId, $briefId] = $this->dispatchedFamily();
        $this->report($kept, $inboxId, $briefId);
        $this->dispatch(new UpdateAgentCommand($kept->id, UpdateAgentData::new(isKept: true)));

        $working = $this->childOf($parent);
        $waiting = $this->childOf($parent);
        $event = new AgentWaitStarted($waiting->actorId(), 'process', 'Tests', new None());
        $this->dispatch(new ListenEventCommand($waiting->actorId(), $event));

        $dismissed = $this->childOf($parent);
        $this->dismissAfterReport($dismissed);

        $this->assertSame([], $this->linesOverToolUses($parent, 7), "Named although {$working->name()} works.");
    }

    public function test_one_line_names_ten_of_twelve_and_counts_the_rest(): void
    {
        Queue::fake();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 3));

        [$parent, $child, $inboxId, $briefId] = $this->dispatchedFamily();
        $children = [$child];
        $this->report($child, $inboxId, $briefId);

        for ($more = 1; $more < 12; $more++) {
            $next = $this->childOf($parent);
            $this->finish($next);
            $children[] = $next;
        }

        $lines = $this->linesOverToolUses($parent, 3);

        $this->assertCount(1, $lines);
        $this->assertStringContainsString($children[9]->name(), $lines[0]);
        $this->assertStringNotContainsString($children[10]->name(), $lines[0]);
        $more = __('delegation.prompts.stopped_agents_more', ['names' => '', 'count' => 2]);

        $this->assertStringContainsString($more, $lines[0]);
    }

    public function test_a_child_with_a_question_is_named_as_waiting_for_an_answer(): void
    {
        Queue::fake();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 1));

        [$parent, $child, $inboxId] = $this->dispatchedFamily();
        $data = CreateMessageData::new('Which branch?')->withAnswerRequested(true);
        $this->asActor($child, fn (): mixed => $this->dispatch(new CreateMessageCommand($inboxId, $data)));

        $lines = $this->linesOverToolUses($parent, 1);

        $this->assertStringContainsString(__('agents.prompts.stopped_agent.question'), $lines[0]);
    }

    public function test_nothing_is_read_before_the_count_is_due_and_nothing_at_all_when_it_is_off(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId, $briefId] = $this->dispatchedFamily();
        $this->report($child, $inboxId, $briefId);

        $reads = $this->queriesOn('agent_assignments', fn (): array => $this->linesOverToolUses($parent, 20));

        $this->assertSame([], $reads);

        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 0));

        $this->assertSame([], $this->linesOverToolUses($parent, 30));
    }

    public function test_it_leaves_once_no_child_is_left_and_comes_back_with_new_work(): void
    {
        Queue::fake();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(StoppedAgentsState::TOOL_USES_BEFORE_REMINDING, 1));

        [$parent, $child] = $this->dispatchedFamily();

        $this->assertTrue($this->follows($parent));

        $this->dismissAfterReport($child);
        $this->linesOverToolUses($parent, 1);

        $this->assertFalse($this->follows($parent));

        $this->childOf($parent);
        $this->finishDispatch($parent);

        $this->assertTrue($this->follows($parent));
    }

    /**
     * A parent that dispatched a child with its brief, as SeedsAssignments gives them.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function dispatchedFamily(): array
    {
        $family = $this->assignedFamily();
        $this->finishDispatch($family[0]);

        return $family;
    }

    /**
     * Sends the hook of the parent's finished dispatch call.
     */
    private function finishDispatch(Actor $parent): void
    {
        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Journal,
            shellCall: None::create(),
            toolSummary: None::create(),
            toolName: new Some('mcp__journal__agents_dispatch'),
        );

        $this->asActor($parent, fn (): HookResponse => $this->dispatch(new ListenHookCommand($parent->actorId(), $call)));
    }

    /**
     * Whether the agent has the state on its stack.
     */
    private function follows(Actor $agent): bool
    {
        $reader = $this->app->make(KnownFrameReader::class);

        return $reader->holdersOf(StoppedAgentsState::class, [$agent->actorId()]) !== [];
    }

    /**
     * Has the child write in the chat of its work, which ends it.
     */
    private function finish(AgentResource $child): void
    {
        $inboxes = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($child));

        foreach ($inboxes as $inbox) {
            $this->asActor($child, fn (): string => $this->write($inbox->id, 'The work is done.'));
        }
    }

    /**
     * Has the child answer its brief, which ends its work.
     */
    private function report(AgentResource $child, string $inboxId, string $briefId): void
    {
        $data = CreateMessageData::new('The routes are read.');
        $command = new CreateMessageCommand($inboxId, $data, repliesToMessageId: new Some($briefId));

        $this->asActor($child, fn (): mixed => $this->dispatch($command));
    }

    /**
     * The lines about stopped child agents the agent holds once it used so many more tools, the oldest first.
     *
     * @return list<string>
     */
    private function linesOverToolUses(Actor $agent, int $uses): array
    {
        for ($use = 0; $use < $uses; $use++) {
            $call = new HookCall('PostToolUse', [], ToolType::Write, shellCall: None::create(), toolSummary: None::create());

            $this->asActor(
                $agent,
                fn (): HookResponse => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)),
            );
        }

        $frame = ActorFrame::query()
            ->where('actor_id', $agent->actorId())
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->option();

        $held = $frame->map(static fn (ActorFrame $found): array => $found->data['heldNotices'] ?? [])->getOrElse([]);
        $lines = [];

        foreach ($held as $source => $notice) {
            if (str_starts_with((string) $source, 'stopped-agents:')) {
                $lines[] = $notice['text'];
            }
        }

        return $lines;
    }
}
