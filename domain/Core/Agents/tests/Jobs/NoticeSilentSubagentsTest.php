<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Jobs\NoticeSilentSubagents;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NoticeSilentSubagents::class)]
final class NoticeSilentSubagentsTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_parent_hears_once_that_its_subagent_has_done_nothing_on_its_work_for_ten_minutes(): void
    {
        Queue::fake();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        $this->app->call([new NoticeSilentSubagents(), 'handle']);
        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $notices = $this->noticesOf($parent->actorId());
        $expected = __('agents.prompts.subagent_silent', ['name' => $child->name, 'inbox' => $inboxId, 'minutes' => 10]);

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
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->travel(11)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $this->assertCount(1, $this->noticesOf($parent->actorId()));
    }

    public function test_a_notice_the_parent_was_given_is_not_held_again_for_the_same_silence(): void
    {
        Queue::fake();
        [$parent] = $this->assignedFamily();
        $this->sessionStartOf($parent);
        $this->travel(11)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        ActorFrame::query()
            ->where('actor_id', $parent->actorId())
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->delete();
        $this->travel(5)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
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
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_a_dismissed_subagent_is_no_reason_for_a_notice(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        Agent::query()->whereKey($child->id)->update(['is_dismissed' => true]);
        $this->travel(11)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_an_assignment_whose_subagent_is_gone_is_skipped(): void
    {
        Queue::fake();
        [$parent, $child] = $this->assignedFamily();
        $this->sessionStartOf($parent);

        Agent::query()->whereKey($child->id)->delete();
        $this->travel(11)->minutes();
        $this->app->call([new NoticeSilentSubagents(), 'handle']);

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
            ->map(static fn (ActorFrame $frame): array => $frame->data['heldNotices'] ?? [])
            ->getOrElse([]);
    }
}
