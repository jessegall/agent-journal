<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Closure;
use Domain\Core\Agents\Jobs\NotifySubagentProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\SubagentNoticeState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\StateTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[StateTest(SubagentNoticeState::class)]
final class SubagentNoticeStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_a_scheduled_job_saved_under_the_old_name_can_still_run(): void
    {
        $previousName = 'Domain\\Core\\Agents\\Jobs\\NoticeSilentSubagents';

        $this->assertTrue(Reflector::matchesType($previousName, NotifySubagentProgress::class));
    }

    public function test_a_parent_gets_one_warning_after_ten_minutes_of_subagent_inactivity(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->app->call([new NotifySubagentProgress(), 'handle']);
        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $notices = $this->noticesOf($parent->actorId());
        $expected = __(
            'agents.prompts.subagent_silent',
            ['name' => $child->name, 'inbox' => $inboxId, 'minutes' => 10],
        );

        $this->assertSame([$expected], array_values($notices));
    }

    public function test_a_subagent_that_ran_a_tool_a_moment_ago_is_not_called_silent_until_it_stays_quiet(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $token = DriverRun::hashOf('child');
        $run = $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $token, AppServerDriver::class));
        $this->recordHookCall($run->id, HookType::PromptSubmitted);

        $this->travel(11)->minutes();
        $this->recordHookCall($run->id, HookType::ToolFinished);
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));
    }

    public function test_losing_the_cache_entry_does_not_repeat_a_notice(): void
    {
        Queue::fake();
        [$parent] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $held = $this->noticesOf($parent->actorId());

        $this->assertCount(1, $held);

        Cache::forget('notices.'.array_key_first($held));

        ActorFrame::query()
            ->where('actor_id', $parent->actorId())
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->delete();
        $this->travel(5)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_a_cache_entry_does_not_hide_an_undelivered_notice(): void
    {
        Queue::fake();
        $this->freezeTime();

        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $stamp = now()->getTimestamp();

        Cache::put("notices.subagent-silence:{$child->id}:{$stamp}", true);

        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));
    }

    public function test_a_subagent_that_reported_is_no_reason_for_a_notice(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->asActor($child, fn (): mixed => $this->dispatch(
            new CreateMessageCommand($inboxId, CreateMessageData::new('Done.'), Some::create($briefId)),
        ));
        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_only_a_subagent_that_still_owes_a_report_is_watched(): void
    {
        Queue::fake();
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->assertSame(1, AgentAssignment::query()->forChildrenPossiblyAtWork()->count());

        $this->asActor($child, fn (): mixed => $this->dispatch(
            new CreateMessageCommand($inboxId, CreateMessageData::new('Done.'), Some::create($briefId)),
        ));

        $this->assertSame(0, AgentAssignment::query()->forChildrenPossiblyAtWork()->count());
    }

    public function test_a_subagent_that_goes_on_leaves_the_stack_of_its_parent_alone(): void
    {
        Queue::fake();
        [$parent] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $check = fn (): mixed => $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->stackReadsOf($check));

        $this->travel(11)->minutes();

        $this->assertNotSame([], $this->stackReadsOf($check));
    }

    public function test_whether_a_subagent_owes_a_report_reads_no_work_of_others(): void
    {
        Queue::fake();
        [, $child] = $this->assignedFamily();
        $this->assignedFamily();
        $this->assignedFamily();

        $read = $this->recordsReadFrom(
            'agent_assignments',
            static fn (): int => Agent::query()->whereKey($child->id)->possiblyAtWork([])->count(),
        );

        $this->assertSame(1, $read);
    }

    public function test_a_dismissed_subagent_is_no_reason_for_a_notice(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        Agent::query()->whereKey($child->id)->update(['is_dismissed' => true]);
        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_an_assignment_whose_subagent_is_gone_is_skipped(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        Agent::query()->whereKey($child->id)->delete();
        $this->travel(11)->minutes();
        $this->app->call([new NotifySubagentProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    /**
     * Records that the run's driver reported a hook of the type.
     */
    private function recordHookCall(string $runId, HookType $type): void
    {
        $this->dispatch(new RecordHookCallCommand($runId, HookCall::ofHookType($type), HookResponse::neutral()));
    }

    /**
     * The notices the actor holds, by their source.
     *
     * @param  string  $actorId
     * @return array<string, string>
     */
    private function noticesOf(string $actorId): array
    {
        return ActorFrame::query()
            ->where('actor_id', $actorId)
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->option()
            ->map(static fn (ActorFrame $frame): array => array_map(
                static fn (array $notice): string => $notice['text'],
                $frame->data['heldNotices'] ?? [],
            ))
            ->getOrElse([]);
    }

    /**
     * The queries of the work that read a whole stack, as a walk under its lock does.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function stackReadsOf(Closure $work): array
    {
        $queries = $this->queriesOn('actor_frames', $work);

        return array_values(
            array_filter(
                $queries,
                static fn (string $sql): bool => str_starts_with($sql, 'select * from "actor_frames"'),
            ),
        );
    }
}
