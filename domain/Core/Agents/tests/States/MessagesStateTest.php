<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\None;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDriver;
use App\Engine\Testing\WorkingLauncher;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Override;
use RuntimeException;

#[StateTest(MessagesState::class)]
final class MessagesStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;

    /**
     * The text.
     */
    private const string TEXT = 'Use the blue one.';

    /**
     * The second text.
     */
    private const string SECOND_TEXT = 'Use the red one.';

    /**
     * The question.
     */
    private const string QUESTION = 'Reply with exactly the word: apple';

    /**
     * The recording of the driver that answers the question.
     */
    private const string RECORDING = 'claude-stream-json-effort-low.jsonl';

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

        Queue::fake([ReplyToMessage::class, ReplyToNotice::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();

        $inbox = $this->inboxes()->create(label: 'Talk', members: [$user, $this->agent]);

        $this->inboxId = $inbox->id;
    }

    public function test_a_message_a_user_writes_queues_the_agents_reply_and_the_agents_own_message_none(): void
    {
        $this->asActor($this->agent, fn (): string => $this->write($this->inboxId));

        Queue::assertNotPushed(ReplyToMessage::class);

        $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_an_agents_question_and_its_answer_start_a_turn_and_an_answer_to_the_answer_none(): void
    {
        $fellow = $this->agentActor();
        $inboxId = $this->inboxes()->create(label: 'Agents', members: [$this->agent, $fellow])->id;

        $questionId = $this->asActor($this->agent, fn (): string => $this->write($inboxId));

        $this->assertReplyQueued($fellow, $questionId);

        $fellowReplyId = $this->asActor(
            $fellow,
            fn (): string => $this->inboxes()->send($inboxId, self::SECOND_TEXT, $questionId)->id,
        );

        $this->assertReplyQueued($this->agent, $fellowReplyId);

        $this->asActor($this->agent, fn () => $this->inboxes()->send($inboxId, self::TEXT, $fellowReplyId));

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_an_agents_answer_to_a_user_starts_no_other_agent_in_the_inbox(): void
    {
        $fellow = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $fellow->actorId()));

        $questionId = $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 2);

        $this->asActor($fellow, fn () => $this->inboxes()->send($this->inboxId, self::SECOND_TEXT, $questionId));

        Queue::assertPushed(ReplyToMessage::class, 2);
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
        $number = $this->inboxes()->findMessage($agentMessageId)->get()->number;

        $this->asActor(
            $this->agent,
            fn (): MessageHeader => $this->inboxes()->addReaction($this->inboxId, $agentMessageId, Reaction::Eyes),
        );

        $this->inboxes()->addReaction($this->inboxId, $userMessageId, Reaction::Heart);

        Queue::assertNotPushed(ReplyToNotice::class);

        $this->inboxes()->addReaction($this->inboxId, $agentMessageId, Reaction::ThumbsUp);

        $values = [
            'name' => $this->domain(ActorNameReader::class)->nameOf($this->actor()->actorId()),
            'reaction' => Reaction::ThumbsUp->value,
            'number' => $number,
        ];

        $notice = __('agents.prompts.reacted', $values);

        Queue::assertPushed(
            ReplyToNotice::class,
            fn (ReplyToNotice $job): bool => $job->notice === $notice && $job->inboxId === $this->inboxId,
        );
    }

    public function test_an_agent_in_the_inbox_replies_a_message(): void
    {
        $this->letRepliesRun();

        $user = $this->actor();

        $agentActor = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agentActor]);
        $prompt = self::presented($inbox->id, 1, self::QUESTION);

        $this->app->instance(DriverLauncher::class, $this->driverShowing(self::RECORDING, self::QUESTION, $prompt));

        $question = $inboxes->send($inbox->id, self::QUESTION);

        $replies = $this->messagesWrittenBy($inbox->id, $agentActor->actorId());

        $this->assertCount(1, $replies);
        $this->assertSame('apple', $replies[0]->body);
        $this->assertSame($question->id, $replies[0]->repliesToMessageId->get());

        $this->assertDatabaseHas('agent_sessions', [
            'actor_id' => $agentActor->actorId(),
            'driver' => StreamJsonDriver::key(),
        ]);

        $actual = $inboxes->messageHeaders(MessageFilters::inInbox($inbox->id)->unreadBy($agentActor))->keys()->all();

        $this->assertSame(
            [],
            $actual,
        );

        $owed = ActorFrame::query()->forActor($agentActor->actorId())->forTypes(['agents.reply_to_message'])->count();

        $this->assertSame(0, $owed);
    }

    public function test_a_message_the_agent_read_already_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->asActor($agent, fn () => $inboxes->findMessages(MessageFilters::inInbox($inbox->id)->unreadBy($agent)));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_changed_message_is_handed_over_again_to_the_agent_it_waits_for(): void
    {
        [, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        Queue::fake();

        $this->dispatch(new UpdateMessageCommand($inboxId, $messageIds[0], UpdateMessageData::new('Goodbye')));

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_a_reply_queued_before_the_inbox_was_deleted_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->dispatch(new DeleteInboxCommand($inbox->id));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_reply_queued_before_the_agent_left_the_inbox_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'),
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $agent->actorId()));

        $this->app->call([new ReplyToMessage($agent->actorId(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_one_turn_replies_to_every_message_that_waits_whichever_job_runs_first(): void
    {
        $this->letRepliesRun();

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $launcher = $this->driverForTwoMessages($inboxId);

        $this->app->instance(DriverLauncher::class, $launcher);

        foreach (array_reverse($messageIds) as $messageId) {
            $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageId), 'handle']);
        }

        $this->assertCount(1, $launcher->starts);

        $actual = $this->domain(InboxesApi::class)
            ->messageHeaders(MessageFilters::inInbox($inboxId)->unreadBy($agent))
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

    public function test_messages_whose_driver_never_started_stay_unread_and_undelivered(): void
    {
        $this->letRepliesRun();

        $launcher = $this->createStub(DriverLauncher::class);

        $launcher->method('driverImageFor')->willReturn(None::create());
        $launcher->method('start')->willThrowException(new RuntimeException('The image is gone.'));

        $this->app->instance(DriverLauncher::class, $launcher);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $this->assertThrows(fn () => $this->app->call([
            new ReplyToMessage($agent->actorId(), $inboxId, $messageIds[1]),
            'handle',
        ]), RuntimeException::class);

        $actual = $this->domain(InboxesApi::class)
            ->messageHeaders(MessageFilters::inInbox($inboxId)->unreadBy($agent))
            ->keys()
            ->all();

        $this->assertSame(
            $messageIds,
            $actual,
        );

        $this->assertSame(0, TurnDelivery::query()->count());
    }

    public function test_messages_a_turn_left_being_handed_over_are_never_handed_over_again_by_themselves(): void
    {
        $this->letRepliesRun();

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $launcher = $this->driverForTwoMessages($inboxId);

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
            ->messageHeaders(MessageFilters::inInbox($inboxId)->unreadBy($agent))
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
            new WorkingLauncher($this->driverForTwoMessages($inboxId), $work),
        );

        $this->app->call([new ReplyToMessage($agent->actorId(), $inboxId, $messageIds[0]), 'handle']);

        $waitingIds = $inboxes->messageHeaders(MessageFilters::inInbox($inboxId)->unreadBy($agent))->keys()->all();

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
        Queue::fake();

        $user = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);
        $first = $inboxes->send($inbox->id, 'Hello');
        $second = $inboxes->send($inbox->id, self::QUESTION);

        return [$agent, $inbox->id, [$first->id, $second->id]];
    }

    public function test_an_agent_replying_a_reply_gets_the_replied_message_as_a_quote(): void
    {
        $this->letRepliesRun();

        $user = $this->actor();

        $agentActor = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user]);
        $replied = $inboxes->send($inbox->id, 'Which fruit?');

        $this->travel(1)->seconds();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $agentActor->actorId()));

        $quoted = '> Which fruit?'."\n\n".self::QUESTION;
        $prompt = self::presented($inbox->id, 2, $quoted);

        $this->app->instance(DriverLauncher::class, $this->driverShowing(self::REPLY_RECORDING, $quoted, $prompt));

        $inboxes->send($inbox->id, self::QUESTION, $replied->id);

        $this->assertContains('apple', $this->bodiesWrittenBy($inbox->id, $agentActor->actorId()));
    }

    /**
     * The recorded driver that writes apple, shown a greeting and then its question in the inbox.
     */
    private function driverForTwoMessages(string $inboxId): RecordedDriver
    {
        $greeting = self::presented($inboxId, 1, 'Hello');
        $question = self::presented($inboxId, 2, self::QUESTION);
        $prompt = $greeting."\n\n".$question;

        return $this->driverShowing(self::RECORDING, self::QUESTION, $prompt);
    }

    /**
     * The recorded driver, with the prompt it was recorded with replaced by the prompt the agent is shown now.
     */
    private function driverShowing(string $recording, string $recordedPrompt, string $prompt): RecordedDriver
    {
        $recorded = File::get(base_path("tests/Recordings/Drivers/{$recording}"));
        $shown = str_replace(self::asRecorded($recordedPrompt), self::asRecorded($prompt), $recorded);
        $path = storage_path('framework/testing/recording-'.uniqid());

        File::put($path, $shown);

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        return RecordedDriver::fromFile($path);
    }

    /**
     * The message as the agent is shown it: the line naming its inbox and number above its text.
     */
    private static function presented(string $inboxId, int $number, string $text): string
    {
        $origin = __('agents.messages.text.origin', [
            'inbox' => $inboxId,
            'number' => $number,
        ]);

        return $origin."\n\n".$text;
    }

    /**
     * The text as a recording holds it: written into a JSON line that is itself written into the recording's JSON.
     */
    private static function asRecorded(string $text): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        $inLine = substr(json_encode($text, $flags), 1, -1);

        return substr(json_encode($inLine, $flags), 1, -1);
    }
}
