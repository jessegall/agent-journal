<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\JournalActor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Models\ActorFrame;
use App\Mcp\JournalServer;
use Closure;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;
use Tests\Support\WorkingLauncher;

#[TestSubject(MessagesState::class)]
final class MessagesStateTest extends EngineTestCase
{
    use PlaysRecordedReplies;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsOutsiders;

    private const string TEXT = 'Use the blue one.';

    private const string SECOND_TEXT = 'Use the red one.';

    /**
     * The recording of the driver that answers the question given as a reply.
     */
    private const string REPLY_RECORDING = 'claude-stream-json-effort-reply.jsonl';

    private Actor $agent;

    private string $inboxId;

    private QueueManager $queue;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->queue = Queue::getFacadeRoot();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();

        $inbox = $this->openInbox('Talk', [$user, $this->agent]);

        $this->inboxId = $inbox->id;
    }

    public function test_a_message_a_user_writes_queues_the_agents_reply_and_the_agents_own_message_none(): void
    {
        $this->asActor($this->agent, fn (): string => $this->write($this->inboxId));

        Queue::assertNotPushed(ReplyToMessage::class);

        $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_the_first_message_in_a_chat_records_the_start_that_is_to_come_and_a_later_one_none(): void
    {
        $this->write($this->inboxId);

        $start = AgentStart::query()->forActor($this->agent)->inInbox($this->inboxId)->sole();

        $this->assertSame(StartCause::First, $start->cause);
        $this->assertSame([], $start->stepsThatAre(StartStepStatus::Running));

        $start->delete();

        $observation = new DeliveryObservation('first', ['message'], TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($this->agent->actorId(), $this->inboxId, $observation));

        $this->write($this->inboxId, self::SECOND_TEXT);

        $this->assertFalse(AgentStart::query()->exists());
    }

    public function test_a_start_to_come_ends_once_the_agent_has_the_message_without_it(): void
    {
        $message = $this->inboxes()->send($this->inboxId, self::TEXT);
        $versions = [$message->id => $message->version];

        $this->asActor($this->agent, fn () => $this->inboxes()->read([$this->inboxId], $versions));

        $this->assertSame(AgentStartStatus::Finished, AgentStart::query()->forActor($this->agent)->sole()->status);
    }

    public function test_the_first_message_of_an_open_run_does_not_record_an_expected_start(): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $this->inboxId,
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
        ));

        $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 1);
        $this->assertFalse(AgentStart::query()->exists());
    }

    public function test_a_message_between_two_agents_records_no_start_to_come(): void
    {
        $fellow = $this->agentActor();
        $inboxId = $this->openInbox('Agents', [$this->agent, $fellow])->id;

        $this->asActor($this->agent, fn (): string => $this->write($inboxId));

        $this->assertFalse(AgentStart::query()->exists());
    }

    public function test_a_message_in_an_inbox_the_agent_is_not_in_reads_none_of_its_runs_or_assignments(): void
    {
        $user = $this->actor();
        $inboxId = $this->openInbox('Others', [$user, $this->agentActor()])->id;
        $tables = [];
        $agentId = $this->agent->actorId();

        DB::listen(static function (QueryExecuted $query) use (&$tables, $agentId): void {
            preg_match_all('/from "(driver_runs|agent_assignments)"/', $query->sql, $found);

            if (in_array($agentId, $query->bindings, true)) {
                array_push($tables, ...$found[1]);
            }
        });

        $this->write($inboxId);

        $this->assertSame([], $tables);
    }

    public function test_with_200_idle_agents_a_message_its_reading_and_a_reaction_reach_only_their_own_agent(): void
    {
        $this->seedIdleAgents(200);

        $agentId = $this->agent->actorId();
        $reachedByMessage = $this->stacksReachedBy(fn (): string => $this->write($this->inboxId));
        $messageId = $this->asActor($this->agent, fn (): string => $this->write($this->inboxId));

        $reachedByReaction = $this->stacksReachedBy(
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $messageId, Reaction::ThumbsUp),
        );

        $reachedByUserReading = $this->stacksReachedBy(
            fn (): mixed => $this->inboxes()->read([$this->inboxId], [$messageId => 1]),
        );

        $this->assertSame([$agentId], $reachedByMessage);
        $this->assertSame([$agentId], $reachedByReaction);
        $this->assertSame([], $reachedByUserReading);
    }

    public function test_an_agent_that_stopped_still_gets_the_message_that_starts_it_again(): void
    {
        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                $this->inboxId,
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
            ),
        );

        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->write($this->inboxId);

        $this->assertStackHolds('agents.reply_to_message');
        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_an_agents_question_and_its_answer_start_a_turn_and_an_answer_to_the_answer_none(): void
    {
        $fellow = $this->agentActor();
        $inboxId = $this->openInbox('Agents', [$this->agent, $fellow])->id;

        $questionId = $this->asActor($this->agent, fn (): string => $this->write($inboxId));

        $this->assertReplyQueued($fellow, $questionId);

        $fellowReplyId = $this->asActor(
            $fellow,
            fn (): string => $this->inboxes()->send($inboxId, self::SECOND_TEXT, new Some($questionId))->id,
        );

        $this->assertReplyQueued($this->agent, $fellowReplyId);

        $replyTo = new Some($fellowReplyId);

        $this->asActor($this->agent, fn () => $this->inboxes()->send($inboxId, self::TEXT, $replyTo));

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_an_agents_answer_to_a_user_starts_no_other_agent_in_the_inbox(): void
    {
        $fellow = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $fellow->actorId()));

        $questionId = $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 2);

        $replyTo = new Some($questionId);

        $this->asActor($fellow, fn () => $this->inboxes()->send($this->inboxId, self::SECOND_TEXT, $replyTo));

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_message_of_the_journal_wakes_every_agent_once_and_their_answers_wake_nobody(): void
    {
        $fellow = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $fellow->actorId()));

        $messageId = $this->current()->actingAsJournal(fn (): string => $this->write($this->inboxId));

        $this->assertReplyQueued($this->agent, $messageId);
        $this->assertReplyQueued($fellow, $messageId);

        $replyTo = new Some($messageId);

        foreach ([$this->agent, $fellow] as $agent) {
            $this->asActor($agent, fn () => $this->inboxes()->send($this->inboxId, self::SECOND_TEXT, $replyTo));
        }

        Queue::assertPushed(ReplyToMessage::class, 2);
        Queue::assertNotPushed(DeliverNotice::class);
        $this->assertFalse(ActorFrame::query()->forActor(JournalActor::ID)->exists());
    }

    public function test_an_agent_answers_a_message_of_the_journal_in_its_chat(): void
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $messageId = $this->current()->actingAsJournal(fn (): string => $this->write($inboxId, self::QUESTION));

        $this->assertReplyQueued($agent, $messageId);

        $prompt = $this->app->make(MessageTextWriter::class)->textsOf($inboxId, [$messageId], $agent)->text;

        $this->app->instance(DriverLauncher::class, $this->driverShowing(self::RECORDING, self::QUESTION, $prompt));

        $this->letRepliesRun();

        $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageId), 'handle']);

        $replies = $this->messagesWrittenBy($inboxId, $agent->actorId());

        $this->assertSame(['apple'], array_column($replies, 'body'));
    }

    public function test_an_answer_to_a_requested_reply_wakes_only_the_agent_that_asked(): void
    {
        $fellow = $this->agentActor();
        $bystander = $this->agentActor();
        $inboxId = $this->openInbox('Agents', [$this->agent, $fellow, $bystander])->id;
        $questionId = $this->asActor($this->agent, fn (): string => $this->write($inboxId));

        $this->asActor($fellow, static function () use ($inboxId, $questionId): void {
            JournalServer::tool(CreateMessageTool::class, [
                'to' => $inboxId,
                'body' => 'Blue is fine. Which shade?',
                'repliesToMessage' => $questionId,
                'requestsAnswer' => true,
            ])->assertHasNoErrors();
        });

        $messages = $this->inboxes()->findMessages(MessageFilters::inInbox($inboxId));
        $request = $messages->last();

        $this->assertTrue($request->requestsAnswer);
        $this->assertReplyQueued($this->agent, $request->id);

        $prompt = $this->app->make(MessageTextWriter::class)->textsOf($inboxId, [$request->id], $this->agent)->text;

        $this->assertStringContainsString(__('agents.messages.text.answer_requested'), $prompt);
        $this->assertStringNotContainsString(__('agents.messages.text.for_your_user'), $prompt);

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $answerId = $this->asActor(
            $this->agent,
            fn (): string => $this->inboxes()->send($inboxId, 'Navy.', new Some($request->id))->id,
        );

        $this->assertReplyQueued($fellow, $answerId);
        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    /**
     * Asserts that a reply of the agent to the message was queued.
     */
    private function assertReplyQueued(Actor $agent, string $messageId): void
    {
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $agent->actorId()
                && $job->messageId === $messageId,
        );
    }

    public function test_a_users_reaction_to_the_agents_message_starts_a_turn_on_the_reaction_and_no_other_does(): void
    {
        $agentMessageId = $this->asActor($this->agent, fn (): string => $this->write($this->inboxId));
        $userMessageId = $this->write($this->inboxId);

        $this->asActor(
            $this->agent,
            fn (): MessageHeader => $this->inboxes()->addReaction($this->inboxId, $agentMessageId, Reaction::Eyes),
        );

        $this->inboxes()->addReaction($this->inboxId, $userMessageId, Reaction::Heart);

        Queue::assertNotPushed(DeliverNotice::class);

        $this->inboxes()->addReaction($this->inboxId, $agentMessageId, Reaction::ThumbsUp);

        $values = [
            'name' => $this->domain(ActorNameReader::class)->nameOf($this->actor()->actorId()),
            'reaction' => Reaction::ThumbsUp->value,
            'message' => $agentMessageId,
        ];

        $notice = __('agents.prompts.reacted', $values);

        Queue::assertPushed(
            DeliverNotice::class,
            fn (DeliverNotice $job): bool => $job->notice === $notice && $job->inboxId === $this->inboxId,
        );
    }

    public function test_what_an_outsider_writes_during_a_turn_waits_for_its_end_and_a_reaction_starts_nothing(): void
    {
        $outsider = $this->outsider();
        $inboxId = $this->sharedInbox($outsider, $this->agent)->id;
        $agentMessageId = $this->asActor($this->agent, fn (): string => $this->write($inboxId));

        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            InboxSubject::of($inboxId),
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
        ));

        $this->asActor($outsider, function () use ($inboxId, $agentMessageId): void {
            $this->write($inboxId);

            $this->inboxes()->addReaction($inboxId, $agentMessageId, Reaction::ThumbsUp);
        });

        Queue::assertPushedTimes(ReplyToMessage::class, 1);
        Queue::assertNotPushed(ReplyToNotice::class);

        $frames = ActorFrame::query()->forActor($this->agent->actorId());

        $this->assertTrue($frames->clone()->forTypes(['agents.reply_to_message'])->exists());

        $this->assertFalse(
            $frames->clone()->forTypes(['agents.reply_during_turn', 'agents.turn_messages'])->exists(),
        );
    }

    public function test_an_agent_in_the_inbox_replies_a_message(): void
    {
        $this->letRepliesRun();

        $user = $this->actor();

        $agentActor = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agentActor]);

        Queue::fakeExcept([DeliverMessage::class]);

        $question = $inboxes->send($inbox->id, self::QUESTION);
        $prompt = self::presented($inbox->id, $question->id, self::QUESTION);

        $this->app->instance(DriverLauncher::class, $this->driverShowing(self::RECORDING, self::QUESTION, $prompt));

        $this->letRepliesRun();

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $question->id), 'handle']);

        $replies = $this->messagesWrittenBy($inbox->id, $agentActor->actorId());

        $this->assertCount(1, $replies);
        $this->assertSame('apple', $replies[0]->body);
        $this->assertSame($question->id, $replies[0]->repliesToMessageId->get());

        $this->assertDatabaseHas('agent_sessions', [
            'actor_id' => $agentActor->actorId(),
            'driver' => StreamJsonDriver::key(),
        ]);

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agentActor);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [],
            $actual,
        );

        $owed = ActorFrame::query()
            ->forActor($agentActor->actorId())
            ->forTypes(['agents.reply_to_message', 'agents.reply_during_turn'])
            ->count();

        $this->assertSame(0, $owed);
    }

    public function test_a_message_the_agent_read_already_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fakeExcept([DeliverMessage::class]);

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->asActor($agent, fn () => $inboxes->read([$inbox->id], [$message->id => $message->version]));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_changed_message_is_handed_over_again_to_the_agent_it_waits_for(): void
    {
        [, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        Queue::fakeExcept([DeliverMessage::class]);

        $this->dispatch(new UpdateMessageCommand($inboxId, $messageIds[0], UpdateMessageData::new('Goodbye')));

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_a_reply_queued_before_the_inbox_was_deleted_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fakeExcept([DeliverMessage::class]);

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->dispatch(new DeleteInboxCommand($inbox->id));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_reply_queued_before_the_agent_left_the_inbox_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fakeExcept([DeliverMessage::class]);

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $agent->actorId()));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_one_turn_replies_to_every_message_that_waits_whichever_job_runs_first(): void
    {
        $this->letRepliesRun();

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $launcher = $this->driverForTwoMessages($inboxId, $messageIds);

        $this->app->instance(DriverLauncher::class, $launcher);

        foreach (array_reverse($messageIds) as $messageId) {
            $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageId), 'handle']);
        }

        $this->assertCount(1, $launcher->starts);

        $actual = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->unreadBy($agent), new MessageHeaders())
            ->keys()
            ->all();

        $this->assertSame(
            [],
            $actual,
        );

        $messagesWrittenBy = $this->messagesWrittenBy($inboxId, $agent->actorId());

        $replyTargets = array_map(
            static fn (MessageContract $message): string => $message->repliesToMessageId->getOrElse(''),
            $messagesWrittenBy,
        );

        $this->assertContains($messageIds[1], $replyTargets);

        $this->assertSame([TurnDeliveryStatus::Accepted], TurnDelivery::query()->get()->pluck('status')->all());
    }

    public function test_messages_whose_driver_never_started_stay_unread_and_wait_for_resume(): void
    {
        $this->letRepliesRun();

        $launcher = $this->createStub(DriverLauncher::class);

        $launcher->method('driverImageFor')->willReturn(None::create());
        $launcher->method('start')->willThrowException(new RuntimeException('The image is gone.'));

        $this->app->instance(DriverLauncher::class, $launcher);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        Exceptions::fake();

        $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageIds[1]), 'handle']);

        Exceptions::assertReported(RuntimeException::class);

        $actual = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->unreadBy($agent), new MessageHeaders())
            ->keys()
            ->all();

        $this->assertSame(
            $messageIds,
            $actual,
        );

        $this->assertSame([TurnDeliveryStatus::Waiting], TurnDelivery::query()->get()->pluck('status')->all());
    }

    public function test_messages_a_turn_left_being_handed_over_are_never_handed_over_again_by_themselves(): void
    {
        $this->letRepliesRun();

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $launcher = $this->driverForTwoMessages($inboxId, $messageIds);

        $this->app->instance(DriverLauncher::class, $launcher);

        $observation = new DeliveryObservation(
            "inbox:{$inboxId}:{$messageIds[1]}",
            $messageIds,
            TurnDeliveryStatus::Sending,
        );

        $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $inboxId, $observation));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageIds[1]), 'handle']);

        $this->assertCount(0, $launcher->starts);

        $actual = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->unreadBy($agent), new MessageHeaders())
            ->keys()
            ->all();

        $this->assertSame(
            $messageIds,
            $actual,
        );
    }

    public function test_a_message_that_comes_in_while_the_driver_starts_keeps_waiting(): void
    {
        $this->letRepliesRun();

        $inboxes = $this->domain(InboxesApi::class);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $user = $this->current()->actor();
        $write = fn () => $inboxes->send($inboxId, 'Wait');
        $work = fn () => $this->asActor($user, $write);

        $this->app->instance(
            DriverLauncher::class,
            new WorkingLauncher($this->driverForTwoMessages($inboxId, $messageIds), $work),
        );

        $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageIds[0]), 'handle']);

        $filters = MessageFilters::inInbox($inboxId)->unreadBy($agent);
        $waitingIds = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertCount(1, $waitingIds);
        $this->assertNotContains($waitingIds[0], $messageIds);
    }

    /**
     * @param  string  $inboxId
     * @param  string  $body
     * @return string
     */
    private function write(string $inboxId, string $body = self::TEXT): string
    {
        return $this->inboxes()->send($inboxId, $body)->id;
    }

    /**
     * @return InboxesApi
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }

    /**
     * Gives that many made-up agents that stopped long ago the state that takes in messages.
     */
    #[WritesRecords('more agents than a test has time to make one by one')]
    private function seedIdleAgents(int $count): void
    {
        $frames = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => "idle-{$number}",
            'depth' => 0,
            'type' => 'agents.messages',
            'data' => '[]',
        ], range(1, $count));

        ActorFrame::query()->insert($frames);
    }

    /**
     * The actors whose stacks the work reads.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function stacksReachedBy(Closure $work): array
    {
        $actorIds = [];

        DB::listen(static function (QueryExecuted $query) use (&$actorIds): void {
            if (str_starts_with($query->sql, 'select * from "actor_frames" where "actor_id" = ?')) {
                $actorIds[] = (string) array_first($query->bindings);
            }
        });

        $work();

        return array_values(array_unique($actorIds));
    }

    /**
     * Fails unless the agent's stack holds a state of the type.
     */
    private function assertStackHolds(string $type): void
    {
        $this->assertTrue(ActorFrame::query()->forActor($this->agent->actorId())->forTypes([$type])->exists());
    }

    /**
     * Lets the queued replies run, for a test that follows a reply to its end.
     */
    private function letRepliesRun(): void
    {
        Queue::swap($this->queue);
    }

    /**
     * @return array
     */
    private function agentWithTwoMessages(): array
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $first = $inboxes->send($inbox->id, 'Hello');
        $second = $inboxes->send($inbox->id, self::QUESTION);

        return [$agent, $inbox->id, [$first->id, $second->id]];
    }

    public function test_an_agent_replying_a_reply_is_pointed_to_the_replied_message(): void
    {
        $this->letRepliesRun();

        $user = $this->actor();

        $agentActor = $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user]);
        $replied = $inboxes->send($inbox->id, 'Which fruit?');

        $this->travel(1)->seconds();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $agentActor->actorId()));

        $recorded = '> Which fruit?'."\n\n".self::QUESTION;
        $quoted = "> In answer to message:{$replied->id}: Which fruit?\n\n".self::QUESTION;

        Queue::fakeExcept([DeliverMessage::class]);

        $question = $inboxes->send($inbox->id, self::QUESTION, new Some($replied->id));
        $prompt = self::presented($inbox->id, $question->id, $quoted);

        $this->app->instance(DriverLauncher::class, $this->driverShowing(self::REPLY_RECORDING, $recorded, $prompt));

        $this->letRepliesRun();

        $this->app->call([new ReplyToMessage($agentActor->actorId(), $inbox->id, $question->id), 'handle']);

        $this->assertContains('apple', $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()));
    }

    /**
     * The recorded driver that writes apple, shown a greeting and then its question in the inbox.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return RecordedDriver
     */
    private function driverForTwoMessages(string $inboxId, array $messageIds): RecordedDriver
    {
        $greeting = self::presented($inboxId, $messageIds[0], 'Hello');
        $question = self::presented($inboxId, $messageIds[1], self::QUESTION);
        $prompt = $greeting."\n\n".$question;

        return $this->driverShowing(self::RECORDING, self::QUESTION, $prompt);
    }
}
