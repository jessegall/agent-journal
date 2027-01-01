<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Overview\AssignedWorkSection;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(GivenWorkState::class)]
final class GivenWorkStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);
    }

    public function test_the_overview_holds_the_work_of_the_child(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $brief = self::briefPrompt($inboxId, $briefId);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($brief, $this->workOf($child));
    }

    public function test_the_overview_names_the_messages_of_the_work_and_reads_none(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $read = $this->queriesOn('messages', function () use ($child, $inboxId, $briefId, $followUpId): void {
            $lines = $this->app->make(AssignedWorkSection::class)->linesFor($child);

            $this->assertSame([
                self::briefPrompt($inboxId, $followUpId),
                __('agents.overview.assigned_work_read', ['messages' => "{$briefId}, {$followUpId}"]),
            ], $lines);
        });

        $this->assertSame([], $read);
    }

    public function test_a_child_that_stops_without_a_report_is_told_to_report_first(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $this->readBrief($child, $inboxId, $briefId);

        $stop = $this->stopOf($child, '');

        $report = "before stopping (inbox:{$inboxId}, message:{$briefId}).";

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertStringContainsString($report, $stop->reason->getOrElse(''));
    }

    public function test_a_child_whose_closing_words_are_its_report_may_stop(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $this->readBrief($child, $inboxId, $briefId);

        $report = "before stopping (inbox:{$inboxId}, message:{$briefId}).";

        $this->assertStringNotContainsString($report, $this->stopOf($child, 'The routes are read.')->reason->getOrElse(''));
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([AppServerDriver::class])]
    #[TestWith([StreamJsonDriver::class])]
    public function test_a_children_tool_report_allows_it_to_stop_and_reaches_the_parent(string $driver): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $tokenHash = DriverRun::hashOf('child-run');
        $run = $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $tokenHash, $driver));

        $this->readBrief($child, $inboxId, $briefId);

        $toolName = new Some('mcp__journal__messages_create');
        $call = new HookCall('PreToolUse', ['tool_use_id' => 'report'], ToolType::Journal, toolName: $toolName);

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $this->asActor($child, function () use ($run, $inboxId): void {
            $this->app->make(CurrentRun::class)->enter($run);

            JournalServer::tool(CreateMessageTool::class, [
                'to' => $inboxId,
                'body' => 'The routes passed.',
            ])->assertHasNoErrors();
        });

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, '')->decision);
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->turn()->hasJustAnswered());

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inboxId,
            'replies_to_message_id' => $briefId,
            'body' => 'The routes passed.',
        ]);

        $this->openRun($parent, '7');

        $first = $this->toolRequestOf($parent)->context->getOrElse('');
        $next = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertStringContainsString('The routes passed.', $first);
        $this->assertStringNotContainsString('The routes passed.', $next);
    }

    public function test_a_question_of_the_child_wakes_its_parent_the_answer_the_child_and_the_result_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $workId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Write about my animal.'));
        $question = $this->asActor($child, fn (): MessageContract => $this->ask($inboxId, $workId));
        $answer = $this->asActor($parent, fn (): MessageContract => $this->ask($inboxId, $question->id));

        $result = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $answer->id));

        foreach ([[$parent, $question], [$child, $answer], [$parent, $result]] as [$reader, $message]) {
            Queue::assertPushed(
                ReplyToMessage::class,
                static fn (ReplyToMessage $reply): bool => $reply->actorId === $reader->actorId()
                    && $reply->messageId === $message->id,
            );
        }
    }

    public function test_more_work_in_answer_to_a_report_wakes_the_child_and_a_plain_answer_does_not(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $workId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Write about my animal.'));
        $report = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $workId));

        $thanks = $this->asActor($parent, fn (): MessageContract => $this->reply($inboxId, $report->id));
        $moreWork = $this->asActor($parent, fn (): MessageContract => $this->ask($inboxId, $report->id));

        $startedIds = Queue::pushed(ReplyToMessage::class)
            ->filter(static fn (ReplyToMessage $reply): bool => $reply->actorId === $child->actorId())
            ->map(static fn (ReplyToMessage $reply): string => $reply->messageId);

        $this->assertContains($moreWork->id, $startedIds);
        $this->assertNotContains($thanks->id, $startedIds);
    }

    public function test_a_reply_to_the_newest_message_ends_the_assignment_and_starts_a_turn_of_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $followUp = self::briefPrompt($inboxId, $followUpId);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($followUp, $this->workOf($child));

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $followUpId));

        $this->assertStringNotContainsString($followUp, $this->workOf($child));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $reply): bool => $reply->actorId === $parent->actorId(),
        );
    }

    public function test_a_reply_to_an_older_message_keeps_the_assignment_open(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $followUpId);

        $haystack = $this->workOf($child);

        $this->assertStringContainsString($needle, $haystack);
    }

    public function test_the_parent_deleting_its_brief_withdraws_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): mixed => $this->dispatch(new DeleteMessageCommand($inboxId, $briefId)));

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $briefId);

        $haystack = $this->workOf($child);

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_deleting_the_parent_ends_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $briefId);

        $haystack = $this->workOf($child);

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_a_reaction_of_the_parent_starts_a_turn_only_on_a_message_that_asked_for_an_answer(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $inboxes = $this->domain(InboxesApi::class);

        $report = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));
        $question = $this->asActor($child, fn (): MessageContract => $this->ask($inboxId, $briefId));

        Queue::fake([DeliverNotice::class]);

        $this->asActor($parent, fn () => $inboxes->addReaction($inboxId, $report->id, Reaction::ThumbsUp));

        Queue::assertNotPushed(DeliverNotice::class);

        $this->asActor($parent, fn () => $inboxes->addReaction($inboxId, $question->id, Reaction::ThumbsUp));

        Queue::assertPushedTimes(DeliverNotice::class, 1);
    }

    public function test_a_child_of_a_deleted_parent_owes_no_answers(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $this->assertTrue($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([$briefId], array_column($triggers->triggersFor($child), 'id'));

        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->assertFalse($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([], $triggers->triggersFor($child));

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the pages.'));
        $this->asActor($child, fn (): string => $this->write($inboxId, 'Done.'));

        $this->assertSame([], $triggers->triggersFor($child));

        $this->assertDatabaseMissing('actor_frames', [
            'type' => 'agents.work_reports',
            'actor_id' => $parent->actorId(),
        ]);
    }

    /**
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     */
    #[TestWith([PrintDriver::class, DriverRunType::Turn])]
    #[TestWith([AppServerDriver::class, DriverRunType::Turn])]
    #[TestWith([StreamJsonDriver::class, DriverRunType::Turn])]
    #[TestWith([Codex\TerminalDriver::class, DriverRunType::Terminal])]
    #[TestWith([Claude\TerminalDriver::class, DriverRunType::Terminal])]
    public function test_an_answer_given_during_a_wait_is_no_report(string $driver, DriverRunType $type): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRunOn($child, $inboxId, $driver, $type);

        $this->readBrief($child, $inboxId, $briefId);

        $processId = $this->awaitedProcessOf($child, $inboxId);

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, '')->decision);

        $this->finishProcess($processId, 0);
        $this->toolRequestOf($child);

        $this->assertSame(HookDecision::Deny, $this->stopOf($child, '')->decision);
    }

    public function test_a_child_that_reported_owes_again_once_it_goes_on_after_a_wait(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, '')->decision);

        $processId = $this->awaitedProcessOf($child, $inboxId);

        $this->finishProcess($processId, 0);
        $this->toolRequestOf($child);

        $this->assertSame(HookDecision::Deny, $this->stopOf($child, '')->decision);
    }

    public function test_after_a_wait_a_bare_done_is_no_report_unless_one_was_sent(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRunOn($child, $inboxId, PrintDriver::class, DriverRunType::Turn);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $processId = $this->awaitedProcessOf($child, $inboxId);

        $this->finishProcess($processId, 0);
        $this->toolRequestOf($child);

        $this->assertSame(HookDecision::Deny, $this->stopOf($child, 'Done.')->decision);
        $this->assertSame(HookDecision::Deny, $this->stopOf($child, '')->decision);

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId, 'All tests pass.'));

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, 'Done.')->decision);
    }

    public function test_a_child_that_asked_for_an_answer_may_stop_and_owes_a_report_once_it_has_it(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $this->readBrief($child, $inboxId, $briefId);

        $question = $this->asActor($child, fn (): MessageContract => $this->ask($inboxId, $briefId));

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, '')->decision);

        $answer = $this->asActor($parent, fn (): MessageContract => $this->reply($inboxId, $question->id));

        $this->readBrief($child, $inboxId, $answer->id);

        $this->assertSame(HookDecision::Deny, $this->stopOf($child, '')->decision);
    }

    /**
     * @param  bool  $isInTurn  whether a turn of the child's own child runs, or its terminal stands idle
     */
    #[TestWith([true])]
    #[TestWith([false])]
    #[WritesRecords('only a whole batch of hooks of a driver opens or closes a turn')]
    public function test_a_child_whose_own_child_is_idle_in_its_terminal_owes_its_report(bool $isInTurn): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $shared = $this->domain(InboxesApi::class)->findFirst(InboxFilters::forActor($grandchild))->get();

        $this->asActor($grandchild, fn (): string => $this->write($shared->id, 'The tests are read.'));

        $this->openRunOn($grandchild, $shared->id, Codex\TerminalDriver::class, DriverRunType::Terminal);

        DriverRun::query()->forActors([$grandchild->actorId()])->update(['is_in_turn' => $isInTurn]);

        $this->openRun($child, $inboxId);

        $this->readBrief($child, $inboxId, $briefId);

        $report = "before stopping (inbox:{$inboxId}, message:{$briefId}).";

        $reason = $this->stopOf($child, '')->reason->getOrElse('');

        $this->assertSame(! $isInTurn, str_contains($reason, $report));
    }

    public function test_seeing_whether_a_child_waits_takes_three_queries_at_most(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $shared = $this->domain(InboxesApi::class)->findFirst(InboxFilters::forActor($grandchild))->get();

        $this->asActor($grandchild, fn (): string => $this->write($shared->id, 'The tests are read.'));

        $assignments = $this->app->make(AssignmentReader::class);
        $waits = $this->app->make(AssignmentWait::class);

        $before = $this->tablesAskedBy(static function () use ($assignments, $inboxId, $child): void {
            $work = $assignments->standingWorkOf($inboxId, $child->actorId())->get();

            $assignments->isWaitingForCommand($work);
        });

        $all = $this->tablesAskedBy(function () use ($waits, $inboxId, $child): void {
            $this->assertFalse($waits->isWaiting($inboxId, $child->actorId()));
        });

        $this->assertLessThanOrEqual(3, count($all) - count($before), implode(', ', $all));
    }

    public function test_a_late_turn_reply_to_an_older_message_keeps_the_newer_one_owed(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);

        $this->readBrief($child, $inboxId, $briefId);

        $laterId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also the pages.'));

        $this->readBrief($child, $inboxId, $laterId);

        $origin = DriverRun::query()->forActors([$child->actorId()])->firstOrFail()->origin();
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($child, static fn () => $inboxes->send(
            $inboxId,
            'The routes are read.',
            new Some($briefId),
            origin: new Some($origin),
        ));

        $report = "before stopping (inbox:{$inboxId}, message:{$laterId}).";

        $this->assertStringContainsString($report, $this->stopOf($child, '')->reason->getOrElse(''));
    }

    public function test_a_message_followed_by_more_work_ends_no_duty_to_report(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'Still busy.', $briefId));
        $this->toolRequestOf($child);

        $stop = $this->stopOf($child, '');

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertStringContainsString("message:{$briefId}", $stop->reason->getOrElse(''));
    }

    public function test_done_after_a_report_and_one_more_command_leaves_nothing_owed(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'All pass.', $briefId));
        $this->toolRequestOf($child);

        $stop = $this->stopOf($child, 'Done.');
        $owed = $this->app->make(RequiredGoals::class)->of($child->actorId());

        $this->assertNotSame(HookDecision::Deny, $stop->decision);
        $this->assertSame([], $owed);
    }

    /**
     * @param  bool  $isAfterCommand  whether the parent writes after the command that follows the report, or before it
     */
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_done_closes_no_message_of_the_parent_that_came_after_the_report(bool $isAfterCommand): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'All pass.', $briefId));

        if ($isAfterCommand) {
            $this->toolRequestOf($child);
        }

        $more = $this->asActor($parent, fn (): string => $this->domain(InboxesApi::class)->send($inboxId, 'Also.')->id);

        if (! $isAfterCommand) {
            $this->toolRequestOf($child);
        }

        $this->stopOf($child, 'Done.');
        $owed = $this->app->make(RequiredGoals::class)->of($child->actorId());

        $this->assertSame([$more], array_column($owed, 'messageId'));
    }

    #[WritesRecords('only a whole batch of hooks of a driver opens or closes a turn')]
    public function test_done_closes_nothing_while_the_childs_own_child_is_busy(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $shared = $this->domain(InboxesApi::class)->findFirst(InboxFilters::forActor($grandchild))->get();
        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);
        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'Halfway.', $briefId));
        $this->toolRequestOf($child);
        $this->asActor($grandchild, fn (): string => $this->write($shared->id, 'The tests are read.'));
        $this->openRunOn($grandchild, $shared->id, Codex\TerminalDriver::class, DriverRunType::Terminal);
        DriverRun::query()->forActors([$grandchild->actorId()])->update(['is_in_turn' => true]);

        $stop = $this->stopOf($child, 'Done.');
        $owed = $this->app->make(RequiredGoals::class)->of($child->actorId());

        $this->assertNotSame(HookDecision::Deny, $stop->decision);
        $this->assertCount(1, $owed);
    }

    public function test_a_second_message_in_a_turn_locks_the_tools_once_at_most(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->openRunOn($child, $inboxId, StreamJsonDriver::class, DriverRunType::Turn);
        $this->readBrief($child, $inboxId, $briefId);
        $more = $this->asActor($parent, fn (): string => $this->domain(InboxesApi::class)->send($inboxId, 'Also.')->id);
        $this->readBrief($child, $inboxId, $more);

        foreach (range(1, 12) as $time) {
            $this->toolRequestOf($child);
        }

        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'Still busy.', $more));
        $decisions = array_map(
            fn (): HookDecision => $this->toolRequestOf($child)->decision,
            range(1, 15),
        );

        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    public function test_a_brief_locks_no_tool_however_long_the_work_takes(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);

        $decisions = array_map(
            fn (): HookDecision => $this->toolRequestOf($child)->decision,
            range(1, 14),
        );

        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    public function test_a_wait_gives_a_child_none_of_its_spent_tools_back(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $this->openRunOn($child, $inboxId, StreamJsonDriver::class, DriverRunType::Turn);
        $this->readBrief($child, $inboxId, $briefId);
        $more = $this->asActor($parent, fn (): string => $this->domain(InboxesApi::class)->send($inboxId, 'And the tests.')->id);
        $this->readBrief($child, $inboxId, $more);

        foreach (range(1, 8) as $time) {
            $this->toolRequestOf($child);
        }

        $processId = $this->awaitedProcessOf($child, $inboxId);
        $this->finishProcess($processId, 0);

        $decisions = array_map(
            fn (): HookDecision => $this->toolRequestOf($child)->decision,
            range(1, 8),
        );

        $this->assertContains(HookDecision::Deny, $decisions);
    }

    /**
     * Records the delivery of the assignment brief to the child.
     */
    private function readBrief(Actor $child, string $inboxId, string $briefId): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $brief = $inboxes->findMessageById($briefId)->get();

        $this->asActor($child, fn () => $inboxes->read([$inboxId], [$briefId => $brief->version]));
    }

    /**
     * Opens a run of the driver in the inbox of the work.
     *
     * @param  Actor  $child
     * @param  string  $inboxId
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     */
    private function openRunOn(Actor $child, string $inboxId, string $driver, DriverRunType $type): void
    {
        $tokenHash = DriverRun::hashOf("run-{$inboxId}");

        $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $tokenHash, $driver, $type));
    }

    /**
     * Has the child start a command and wait for it, and gives back the id of the process.
     */
    private function awaitedProcessOf(Actor $child, string $inboxId): string
    {
        $processId = $this->backgroundProcessOf($child, $inboxId, 'the test suite', 'npm test');
        $command = new AwaitProcessCommand($processId, new Some($inboxId));

        $this->asActor($child, fn () => $this->dispatch($command));

        return $processId;
    }

    /**
     * The answer to the actor's driver asking to stop with the closing words.
     */
    private function stopOf(Actor $actor, string $words): HookResponse
    {
        $call = new HookCall('Stop', ['last_assistant_message' => $words], ToolType::Other);

        return $this->asActor(
            $actor,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->actorId(), $call)),
        );
    }

    /**
     * Writes the signed-in agent's answer to the message on purpose.
     */
    private function reply(string $inboxId, string $messageId, string $words = 'Done.'): MessageContract
    {
        $data = CreateMessageData::new($words);

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: Some::create($messageId)));
    }

    /**
     * Replies to the message and asks for an answer, so the reply wakes the one it answers.
     */
    private function ask(string $inboxId, string $messageId): MessageContract
    {
        $data = CreateMessageData::validateAndCreate([
            'body' => 'Which animal?',
            'requestsAnswer' => true,
        ]);

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: Some::create($messageId)));
    }

    /**
     * The work of the child agent as its overview holds it; empty when it has none left.
     */
    private function workOf(Actor $child): string
    {
        return implode("\n", $this->app->make(AssignedWorkSection::class)->linesFor($child));
    }

    /**
     * Where the child agent reads its work, whose newest part is the message.
     */
    private static function briefPrompt(string $inboxId, string $messageId): string
    {
        return __('agents.overview.assigned_work_line', [
            'inbox' => $inboxId,
            'message' => $messageId,
        ]);
    }
}
