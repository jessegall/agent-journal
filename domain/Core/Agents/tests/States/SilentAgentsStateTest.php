<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Closure;
use Domain\Core\Agents\Jobs\NotifyWorkProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\SilentAgentsState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SilentAgentsState::class)]
final class SilentAgentsStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_a_parent_gets_one_warning_after_ten_minutes_of_child_inactivity(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->app->call([new NotifyWorkProgress(), 'handle']);
        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $notices = $this->noticesOf($parent->actorId());
        $expected = __(
            'agents.prompts.started_agent_silent',
            ['name' => $child->name, 'inbox' => $inboxId, 'minutes' => 10],
        );

        $this->assertSame([$expected], array_values($notices));
    }

    public function test_a_child_that_ran_a_tool_a_moment_ago_is_not_called_silent_until_it_stays_quiet(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $token = DriverRun::hashOf('child');
        $run = $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $token, AppServerDriver::class));
        $this->recordHookCall($run->id, HookType::PromptSubmitted);

        $this->travel(11)->minutes();
        $this->recordHookCall($run->id, HookType::ToolFinished);
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));
    }

    #[WritesRecords('a notice that was taken from the stack while the cache forgot it')]
    public function test_losing_the_cache_entry_does_not_repeat_a_notice(): void
    {
        Queue::fake();
        [$parent] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $held = $this->noticesOf($parent->actorId());

        $this->assertCount(1, $held);

        Cache::forget('notices.'.array_key_first($held));

        ActorFrame::query()
            ->where('actor_id', $parent->actorId())
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->delete();
        $this->travel(5)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_a_cache_entry_does_not_hide_an_undelivered_notice(): void
    {
        Queue::fake();
        $this->freezeTime();

        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $stamp = now()->getTimestamp();

        Cache::put("notices.agent-silence:{$child->id}:{$stamp}", true);

        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));
    }

    public function test_the_stack_of_a_parent_that_was_warned_is_left_alone_until_the_child_changes(): void
    {
        Queue::fake();

        [$parent] = $this->assignedFamily();

        $this->sessionStartOf($parent);
        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));

        DB::enableQueryLog();

        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $written = preg_grep('/^(insert|update|delete)/', array_column(DB::getQueryLog(), 'query'));

        $this->assertSame([], $written);
    }

    public function test_a_child_that_stopped_without_a_word_starts_its_parent_once(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $this->openRun($child, $inboxId);
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->sole()->id));

        $this->app->call([new NotifyWorkProgress(), 'handle']);
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $expected = __('agents.prompts.started_agent_stopped_wordless', ['name' => $child->name, 'inbox' => $inboxId]);

        $this->assertSame([$expected], array_values($this->noticesOf($parent->actorId())));
    }

    public function test_a_child_that_reported_is_no_reason_for_a_notice(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->asActor($child, fn (): mixed => $this->dispatch(
            $this->doneMessage($inboxId, $briefId),
        ));
        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_only_a_child_that_still_owes_a_report_is_watched(): void
    {
        Queue::fake();
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->assertSame(1, AgentAssignment::query()->forChildrenPossiblyAtWork()->count());

        $this->asActor($child, fn (): mixed => $this->dispatch(
            $this->doneMessage($inboxId, $briefId),
        ));

        $this->assertSame(0, AgentAssignment::query()->forChildrenPossiblyAtWork()->count());
    }

    public function test_a_child_that_goes_on_leaves_the_stack_of_its_parent_alone(): void
    {
        Queue::fake();
        [$parent] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $check = fn (): mixed => $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->stackReadsOf($check));

        $this->travel(11)->minutes();

        $this->assertNotSame([], $this->stackReadsOf($check));
    }

    public function test_whether_a_child_owes_a_report_reads_no_work_of_others(): void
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

    public function test_a_dismissed_child_is_no_reason_for_a_notice(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->dismissAfterReport($child);
        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    #[WritesRecords('an assignment without its agent, which a delete by command takes along')]
    public function test_an_assignment_whose_child_is_gone_is_skipped(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        Agent::query()->whereKey($child->id)->delete();
        $this->travel(11)->minutes();
        $this->app->call([new NotifyWorkProgress(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    /**
     * The message of a child that says it is done, in answer to its brief.
     */
    private function doneMessage(string $inboxId, string $briefId): CreateMessageCommand
    {
        $data = CreateMessageData::new('Done.');

        return new CreateMessageCommand($inboxId, $data, repliesToMessageId: Some::create($briefId));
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
     * The queries of the work that read the whole stack of an actor, as a walk does.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function stackReadsOf(Closure $work): array
    {
        $readsStack = '/^select \* from "actor_frames" where "actor_id" = \?/';

        return array_values(preg_grep($readsStack, $this->queriesOn('actor_frames', $work)));
    }
}
