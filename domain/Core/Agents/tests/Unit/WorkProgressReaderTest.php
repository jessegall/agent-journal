<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentsAtWork;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\WorkProgressReader;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\WorkProgresses;
use Domain\Core\Agents\WorkStandings;
use Domain\Core\Agents\WorkToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkProgressReader::class)]
final class WorkProgressReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use SeedsInbox;

    public function test_a_brief_that_is_the_newest_message_is_only_read_once(): void
    {
        Queue::fake();

        [, $child] = $this->assignedFamily();

        $agents = $this->domain(AgentsApi::class);
        $filters = AgentFilters::all()->only($child->id);
        $progresses = $this->app->make(WorkProgresses::class);
        $queries = $this->queriesOn('messages', fn () => $agents->findMany($filters, $progresses));
        $messageReads = array_filter(
            $queries,
            static fn (string $sql): bool => str_starts_with($sql, 'select "messages".* from "messages"')
                || str_starts_with($sql, 'select * from "messages"'),
        );

        $this->assertCount(1, $messageReads);
    }

    public function test_a_journal_child_is_done_once_it_wrote_the_newest_message(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $result = 'nine';
        $waiting = $this->progressOf($child);

        $this->assertSame(WorkStatus::Starting, $waiting->status);
        $this->assertTrue($waiting->work->isDefined());
        $this->assertTrue($waiting->result->isEmpty());

        $this->asActor($child, fn (): string => $this->write($inboxId, $result));

        $this->assertSame(WorkStatus::Finished, $this->progressOf($child)->status);
        $this->assertSame($result, $this->progressOf($child)->result->get());

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Count again.'));

        $this->assertSame(WorkStatus::Starting, $this->progressOf($child)->status);
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([StreamJsonDriver::class, 'opus'])]
    #[TestWith([AppServerDriver::class, 'gpt-6-luna'])]
    public function test_a_thank_you_after_the_answer_leaves_a_child_done_and_a_new_question_does_not(
        string $driver,
        string $model,
    ): void {
        Queue::fake();

        $accountId = $this->heldAccount($this->app->make($driver::provider()), 'Subagent');
        $data = CreateAgentData::new(driver: $driver, model: $model, effort: 'low');
        $child = $this->dispatch(new CreateAgentCommand($accountId, $data));

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily(new Some($child));

        $reportId = $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'Nine.', $briefId));

        $this->asActor($parent, fn (): string => $this->replyTo($inboxId, 'Thank you.', $reportId));

        $this->assertSame(WorkStatus::Finished, $this->progressOf($child)->status);
        $this->assertSame('Nine.', $this->progressOf($child)->result->get());
        $this->assertSame([], $this->idsAtWork($child));

        $this->asActor(
            $parent,
            fn (): string => $this->replyTo($inboxId, 'And ten?', $reportId, isReplyRequested: true),
        );

        $this->assertSame(WorkStatus::Starting, $this->progressOf($child)->status);
        $this->assertSame([$child->id], $this->idsAtWork($child));
    }

    public function test_a_child_counts_from_the_message_that_gave_it_the_job_it_is_on(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->travel(1)->hours();
        $this->asActor($child, fn (): string => $this->write($inboxId, 'Halfway.'));

        $this->assertSame(60, $this->progressOf($child)->minutes());

        $this->travel(4)->hours();
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Now count the pears.'));

        $this->travel(10)->minutes();
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'And the plums.'));

        $startedAt = $this->progressOf($child)->startedAt;

        $this->assertSame(10, (int) $startedAt->diffInMinutes(CarbonImmutable::now()));
    }

    public function test_a_child_does_not_run_while_only_its_parent_works_in_their_inbox(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'nine'));

        $this->startToolRun($parent, $inboxId, 'parent.php');

        $this->assertSame(WorkStatus::Finished, $this->progressOf($child)->status);

        $this->startToolRun($child, $inboxId, 'child.php');

        $this->assertSame(WorkStatus::Running, $this->progressOf($child)->status);
    }

    public function test_a_child_stays_starting_until_a_hook_and_stops_once_its_run_ends(): void
    {
        Queue::fake();

        // All of it in one second, of which a message keeps the moment and a run does not.
        $this->travelTo(now()->startOfSecond()->addMilliseconds(500));

        [, $child, $inboxId] = $this->assignedFamily();
        $token = DriverRun::hashOf('child');
        $run = $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $token, AppServerDriver::class));

        $this->assertSame(WorkStatus::Starting, $this->progressOf($child)->status);

        $call = HookCall::ofHookType(HookType::PromptSubmitted);
        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $this->assertSame(WorkStatus::Running, $this->progressOf($child)->status);

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertSame(WorkStatus::Stopped, $this->progressOf($child)->status);
    }

    #[TestWith(['cut'])]
    #[TestWith(['ended'])]
    #[TestWith(['parent'])]
    public function test_a_child_whose_turn_was_cut_short_is_stopped_although_it_reported_before(string $how): void
    {
        Queue::fake();
        $this->app->instance(ProcessLauncher::class, Mockery::spy(ProcessLauncher::class));

        [, $child, $inboxId] = $this->assignedFamily();
        $run = $this->startTurn($child, $inboxId, 'first');

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Halfway.'));

        match ($how) {
            'cut' => $this->dispatch(new CutOffDriverRunCommand($child->actorId(), $run)),
            'ended' => $this->dispatch(new EndDriverRunCommand($run)),
            'parent' => $this->stopFromAbove($run),
        };

        $words = $how === 'parent' ? 'parent_stopped' : 'cut_off';
        $reason = __('agents.work_status.reason.'.$words);
        $label = __('agents.work_status.label.stopped_because', ['reason' => $reason]);

        $this->assertSame(WorkStatus::Stopped, $this->progressOf($child)->status);
        $this->assertSame($label, $this->progressOf($child)->label());
        $this->assertSame(WorkStatus::Stopped, $this->standingOf($child));

        $this->startTurn($child, $inboxId, 'second');

        $this->assertSame(WorkStatus::Running, $this->progressOf($child)->status);
    }

    public function test_a_child_that_only_read_a_thank_you_stays_done(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $first = $this->startTurn($child, $inboxId, 'first');

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Nine.'));
        $this->finishTurn($first);
        $this->travel(1)->minutes();
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Thanks.'));

        $second = $this->startTurn($child, $inboxId, 'second');
        $this->recordTool($second, HookType::ToolRequested, ToolType::Journal, '1');
        $this->finishTurn($second);

        $this->assertSame(WorkStatus::Finished, $this->progressOf($child)->status);
        $this->assertSame('Nine.', $this->progressOf($child)->result->get());
        $this->assertSame(WorkStatus::Finished, $this->standingOf($child));
    }

    public function test_a_child_that_worked_on_a_later_message_and_wrote_nothing_has_no_report(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $first = $this->startTurn($child, $inboxId, 'first');

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Nine.'));
        $this->finishTurn($first);
        $this->travel(1)->minutes();
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Count the plums.'));

        $second = $this->startTurn($child, $inboxId, 'second');
        $this->recordTool($second, HookType::ToolRequested, ToolType::Shell, '1');
        $this->finishTurn($second);

        $this->assertSame(WorkStatus::Stopped, $this->progressOf($child)->status);
        $this->assertSame(
            __('agents.work_status.label.stopped_because', ['reason' => __('agents.work_status.reason.no_report')]),
            $this->progressOf($child)->label(),
        );
    }

    public function test_thanked_and_cut_short_children_are_read_at_once(): void
    {
        Queue::fake();

        $reader = $this->app->make(WorkProgressReader::class);
        $children = [];

        $queriesOf = function (int $count) use (&$children, $reader): int {
            while (count($children) < 2 * $count) {
                $children[] = $this->thankedChild('thanked-'.count($children))->id;
                $children[] = $this->cutShortChild('cut-'.count($children))->id;
            }

            $agents = Agent::query()->whereKey($children)->get();
            $queries = 0;

            DB::listen(static function () use (&$queries): void {
                $queries++;
            });

            $progress = $reader->progressOf($agents);
            $statuses = array_count_values(array_map(self::statusValueOf(...), $progress));

            $this->assertSame([WorkStatus::Finished->value => $count, WorkStatus::Stopped->value => $count], $statuses);

            return $queries;
        };

        $this->assertSame($queriesOf(1), $queriesOf(3));
    }

    /**
     * The value of the status of the progress.
     */
    private static function statusValueOf(WorkProgress $progress): string
    {
        return $progress->status->value;
    }

    /**
     * A child that reported, was thanked and only read that.
     */
    private function thankedChild(string $token): AgentResource
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $first = $this->startTurn($child, $inboxId, $token.'-first');

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Nine.'));
        $this->finishTurn($first);
        $this->travel(1)->minutes();
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Thanks.'));
        $this->finishTurn($this->startTurn($child, $inboxId, $token.'-second'));

        return $child;
    }

    /**
     * A child that wrote halfway and whose turn ended before its stop.
     */
    private function cutShortChild(string $token): AgentResource
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $run = $this->startTurn($child, $inboxId, $token);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'Halfway.'));
        $this->dispatch(new EndDriverRunCommand($run));

        return $child;
    }

    /**
     * Opens a turn of the child in the inbox that received its prompt, and gives the run's id.
     */
    private function startTurn(AgentResource $child, string $inboxId, string $token): string
    {
        $hash = DriverRun::hashOf($token);
        $command = new CreateDriverRunCommand($child->actorId(), $inboxId, $hash, AppServerDriver::class);
        $run = $this->dispatch($command);
        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        return $run->id;
    }

    /**
     * Ends the turn as its driver does when it came to its stop.
     */
    private function finishTurn(string $runId): void
    {
        $call = HookCall::ofHookType(HookType::StopRequested);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        $this->dispatch(new EndDriverRunCommand($runId));
    }

    /**
     * Stops the turn as a stop of the agent above does, after which its driver ends it.
     */
    private function stopFromAbove(string $runId): void
    {
        $this->dispatch(new StopDriverRunCommand($runId, StoppedWork::Paused));
        $this->dispatch(new EndDriverRunCommand($runId));
    }

    /**
     * The status of the child as a list reads it.
     */
    private function standingOf(AgentResource $child): WorkStatus
    {
        $standings = $this->app->make(WorkStandings::class);

        $filters = AgentFilters::all()->only($child->id);

        return $this->domain(AgentsApi::class)->findMany($filters, $standings)->sole()->status;
    }

    public function test_a_child_on_the_users_machine_goes_from_waiting_straight_to_work(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $childId = $child->actorId();
        $run = $this->startTurnOnUserMachine($child, $inboxId);

        $receiveHook = function (HookType $hook) use ($run, $childId): void {
            $call = HookCall::ofHookType($hook);

            $this->dispatch(new ListenHookCommand($childId, $call));
            $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));
        };

        $statuses = [$this->progressOf($child)->status];

        $receiveHook(HookType::PromptSubmitted);
        $statuses[] = $this->progressOf($child)->status;

        $wait = new AgentWaitStarted($childId, 'process', 'Tests', new Some($inboxId));
        $this->dispatch(new ListenEventCommand($childId, $wait));
        $receiveHook(HookType::SessionEnded);
        $statuses[] = $this->progressOf($child)->status;

        $ended = new BackgroundProcessEnded('process', $childId, $inboxId, 'Tests', false, new Some(0));
        $this->dispatch(new ListenEventCommand($childId, $ended));
        $statuses[] = $this->progressOf($child)->status;

        $receiveHook(HookType::PromptSubmitted);
        $statuses[] = $this->progressOf($child)->status;

        $this->dispatch(new EndDriverRunCommand($run->id));
        $statuses[] = $this->progressOf($child)->status;

        $this->assertSame([
            WorkStatus::Starting,
            WorkStatus::Running,
            WorkStatus::Waiting,
            WorkStatus::Waiting,
            WorkStatus::Running,
            WorkStatus::Stopped,
        ], $statuses);

        $isForParent = static fn (DeliverNotice $job): bool => $job->actorId === $parent->actorId();

        Queue::assertNotPushed(DeliverNotice::class, $isForParent);
    }

    public function test_the_activity_of_a_child_leaves_out_its_other_work_and_finds_one_tool_by_its_request(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $other = $this->openInbox('Other work', [$parent, $child]);

        $this->startToolRun($child, $inboxId, 'given.php');
        $secondRequestId = $this->startToolRun($child, $other->id, 'other.php');

        $calls = $this->callsOf($child);

        $this->assertCount(1, $calls);
        $this->assertSame('given.php', $calls[0]->request->detail->get());
        $this->assertCount(1, $this->callsOf($child, new Some($calls[0]->request->id)));
        $this->assertSame([], $this->callsOf($child, new Some($secondRequestId)));
    }

    /**
     * The tools the agent used for its work, or only that of the request.
     *
     * @param  AgentResource  $agent
     * @param  Option<string>  $requestId
     * @return list<DriverRunToolCall>
     */
    private function callsOf(AgentResource $agent, Option $requestId = new None()): array
    {
        $format = $this->app->make(WorkToolCalls::class);

        foreach ($requestId as $id) {
            $format = $format->ofRequest($id);
        }

        return $this->domain(AgentsApi::class)->findMany(AgentFilters::all()->only($agent->id), $format)->sole();
    }

    /**
     * Starts a turn of the child as a child agent on the user's own machine.
     */
    private function startTurnOnUserMachine(AgentResource $child, string $inboxId): DriverRunResource
    {
        $token = DriverRun::hashOf(Str::random());

        return $this->dispatch(new CreateDriverRunCommand(
            $child->actorId(),
            $inboxId,
            $token,
            RelayDriver::class,
            DriverRunType::Terminal,
        ));
    }

    public function test_the_activity_of_a_child_holds_only_its_own_runs(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->startToolRun($parent, $inboxId, 'parent.php');
        $this->startToolRun($child, $inboxId, 'child.php');

        $calls = $this->callsOf($child);

        $this->assertCount(1, $calls);
        $this->assertSame('child.php', $calls[0]->request->detail->get());
    }

    public function test_a_child_uses_its_newest_tool_until_that_finishes(): void
    {
        Queue::fake();

        [, $child, $inboxId] = $this->assignedFamily();
        $token = DriverRun::hashOf('child');
        $run = $this->dispatch(
            new CreateDriverRunCommand($child->actorId(), $inboxId, $token, StreamJsonDriver::class),
        );

        $this->recordTool($run->id, HookType::ToolRequested, ToolType::Read, 'one');
        $this->recordTool($run->id, HookType::ToolRequested, ToolType::Shell, 'two');

        $this->assertSame(ToolType::Shell, $this->progressOf($child)->currentTool->get());

        $this->recordTool($run->id, HookType::ToolFinished, ToolType::Shell, 'two');

        $this->assertTrue($this->progressOf($child)->isRunning());
        $this->assertTrue($this->progressOf($child)->currentTool->isEmpty());
    }

    public function test_a_child_waiting_for_a_command_names_the_reason(): void
    {
        Queue::fake();

        [, $child, $inboxId] = $this->assignedFamily();
        $wait = new AgentWaitStarted($child->actorId(), 'process', 'Tests', new Some($inboxId));

        $this->dispatch(new ListenEventCommand($child->actorId(), $wait));

        $progress = $this->progressOf($child);
        $this->assertSame(WorkStatus::Waiting, $progress->status);
        $this->assertSame(__('agents.work_status.wait.process'), $progress->label());
        $this->assertSame(IconStatus::Resting, $progress->iconStatus());
        $this->assertSame(StateTone::Waiting, $progress->tone());
    }

    public function test_a_child_waiting_for_its_own_child_shows_that_agents_name(): void
    {
        Queue::fake();

        [, $child, $inboxId] = $this->assignedFamily();
        $nested = $this->childStartedBy($child, $inboxId);

        $progress = $this->progressOf($child);
        $this->assertSame(WorkStatus::Waiting, $progress->status);
        $this->assertSame(__('agents.work_status.wait.agent', ['name' => $nested->name]), $progress->label());
        $this->assertSame(IconStatus::Resting, $progress->iconStatus());
    }

    #[WritesRecords('more finished children than a test has time to start')]
    public function test_finished_children_are_not_loaded_to_find_working_children(): void
    {
        Queue::fake();
        [, $child, $inboxId] = $this->assignedFamily();

        $nested = $this->childStartedBy($child, $inboxId);
        $work = AgentAssignment::query()->forChildren([$nested->id])->sole();
        $this->asActor($nested, fn (): string => $this->write($work->inbox_id, 'Done.'));
        $numberBeforeCopies = (int) DB::table('agents')->max('number') + 1000;
        DB::statement('set local session_replication_role = replica');
        DB::statement(<<<'SQL'
            insert into agents
            select (jsonb_populate_record(null::agents, to_jsonb(agents) || jsonb_build_object(
                'id', lpad(copy::text, 26, '0'),
                'actor_id', lpad(copy::text, 26, 'a'),
                'number', ?::integer + copy
            ))).*
            from agents, generate_series(1, 300) as copy
            where agents.id = ?
            SQL, [$numberBeforeCopies, $nested->id]);
        DB::statement('set local session_replication_role = default');

        $this->travel(2)->days();
        $this->childStartedBy($child, $inboxId);
        $loaded = 0;
        Agent::retrieved(static function () use (&$loaded): void {
            $loaded++;
        });

        $progress = $this->progressOf($child);

        $this->assertSame(WorkStatus::Waiting, $progress->status);
        $this->assertLessThan(20, $loaded);
    }

    public function test_children_that_each_wait_for_a_child_of_their_own_are_read_at_once(): void
    {
        Queue::fake();

        $reader = $this->app->make(WorkProgressReader::class);
        $children = [];
        $counts = [];

        foreach (range(1, 3) as $number) {
            [, $child, $inboxId] = $this->assignedFamily();

            $this->childStartedBy($child, $inboxId);

            $children[] = $child->id;

            $agents = Agent::query()->whereKey($children)->get();
            $progress = [];

            $counts[] = count($this->tablesAskedBy(function () use (&$progress, $reader, $agents): void {
                $progress = $reader->progressOf($agents);
            }));

            $this->assertCount($number, $progress);
            $this->assertSame([WorkStatus::Waiting], array_values(array_unique(array_column($progress, 'status'), SORT_REGULAR)));
        }

        $this->assertSame($counts[0], $counts[2]);
    }

    public function test_children_that_wait_for_a_command_are_read_at_once_each_in_its_own_inbox(): void
    {
        Queue::fake();

        $reader = $this->app->make(WorkProgressReader::class);
        $children = [];
        $counts = [];

        foreach (range(1, 3) as $number) {
            [, $child, $inboxId] = $this->assignedFamily();

            $waitsIn = $number === 2 ? $this->openInbox('Elsewhere', [$child])->id : $inboxId;
            $wait = new AgentWaitStarted($child->actorId(), 'process', 'Tests', new Some($waitsIn));

            $this->dispatch(new ListenEventCommand($child->actorId(), $wait));

            $children[] = $child->id;
            $agents = Agent::query()->whereKey($children)->get();
            $progress = [];

            $this->app->forgetScopedInstances();
            $reader = $this->app->make(WorkProgressReader::class);

            $counts[] = count($this->tablesAskedBy(function () use (&$progress, $reader, $agents): void {
                $progress = $reader->progressOf($agents);
            }));
        }

        $this->assertSame($counts[0], $counts[2]);
        $this->assertSame(
            [WorkStatus::Waiting, WorkStatus::Starting, WorkStatus::Waiting],
            array_map(static fn (string $id): WorkStatus => $progress[$id]->status, $children),
        );
    }

    public function test_children_that_start_together_are_read_at_once(): void
    {
        Queue::fake();

        $reader = $this->app->make(WorkProgressReader::class);
        $children = [];

        $queriesOf = function (int $count) use (&$children, $reader): int {
            while (count($children) < $count) {
                [, $child] = $this->assignedFamily();

                $children[] = $child->id;
            }

            $agents = Agent::query()->whereKey($children)->get();
            $queries = 0;

            DB::listen(static function () use (&$queries): void {
                $queries++;
            });

            foreach ($reader->progressOf($agents) as $progress) {
                $this->assertSame(WorkStatus::Starting, $progress->status);
            }

            return $queries;
        };

        $this->assertSame($queriesOf(1), $queriesOf(4));
    }

    /**
     * An agent the child started for its own work in the inbox.
     */
    private function childStartedBy(AgentResource $child, string $inboxId): AgentResource
    {
        $nested = $this->agentOn($child->accountId);
        $nestedInbox = $this->openInbox('Routes', [$child, $nested]);
        $data = AssignmentReceiptData::new(InboxSubject::of($inboxId), hash('sha256', $nested->id), hash('sha256', 'read'));
        $command = new AssignAgentCommand($child->id, $nested->id, $nestedInbox->id, 'Read the API routes.', $data);

        $this->asActor($child, fn () => $this->dispatch($command));

        return $nested;
    }

    public function test_an_agent_that_is_no_child_is_left_out(): void
    {
        [$parent] = $this->assignedFamily();

        $agents = $this->domain(AgentsApi::class);

        $progress = $this->app->make(WorkProgresses::class);

        $this->assertEmpty($agents->findMany(AgentFilters::all()->only($parent->id), $progress));
        $this->assertSame([], $this->callsOf($parent));
    }

    /**
     * Records that the run requests or finishes the tool call with the id.
     */
    private function recordTool(string $runId, HookType $event, ToolType $type, string $callId): void
    {
        $call = new HookCall($event->value, ['tool_use_id' => $callId], $type, toolName: new Some($type->name));

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Lets the agent read the file in a run about the inbox.
     */
    private function startToolRun(AgentResource $agent, string $inboxId, string $file): string
    {
        $token = DriverRun::hashOf($file);
        $run = $this->dispatch(
            new CreateDriverRunCommand($agent->actorId(), $inboxId, $token, StreamJsonDriver::class),
        );
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Read,
            toolName: new Some('Read'),
            toolSummary: new Some($file),
        );

        return $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()))->id;
    }

    /**
     * The id of the agent while it is found among those at work.
     *
     * @param  AgentResource  $agent
     * @return list<string>
     */
    private function idsAtWork(AgentResource $agent): array
    {
        $agents = Agent::query()->whereKey($agent->id);

        return array_keys($this->app->make(WorkProgressReader::class)->atWorkAmong($agents));
    }

    /**
     * How far the child agent is, which also says whether it counts as one at work.
     */
    private function progressOf(AgentResource $child): WorkProgress
    {
        $agents = $this->domain(AgentsApi::class);
        $progresses = $this->app->make(WorkProgresses::class);
        $progress = $agents->findMany(AgentFilters::all()->only($child->id), $progresses)->sole();
        $started = AgentFilters::startedUnder($agents->findOrFailById($child->id)->originSubject->get());
        $atWork = $agents->findMany($started, $this->app->make(AgentsAtWork::class));

        $this->assertSame(! $progress->status->isOver(), $atWork->has($child->id));

        return $progress;
    }
}
