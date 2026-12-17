<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use App\Engine\Testing\WorkingLauncher;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Override;
use PhpOption\None;
use PhpOption\Some;
use RuntimeException;

#[StateTest(MessagesState::class)]
final class MessagesStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;

    private const string TEXT = 'Use the blue one.';

    private const string SECOND_TEXT = 'Use the red one.';

    /**
     * The question.
     */
    private const string QUESTION = 'Reply with exactly the word: apple';

    private Actor $agent;

    private string $inboxId;

    private QueueManager $queue;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->queue = Queue::getFacadeRoot();

        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();

        $inbox = $this->inboxes()->create(CreateInboxData::from(['label' => 'Talk']), [$user, $this->agent]);

        $this->inboxId = $inbox->id;
    }

    public function test_a_message_a_user_writes_queues_the_agents_reply_and_the_agents_own_message_none(): void
    {
        $this->asActor($this->agent, fn (): string => $this->write($this->inboxId));

        Queue::assertNotPushed(ReplyToMessage::class);

        $this->write($this->inboxId);

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_a_message_written_during_the_turn_reaches_the_agent_with_its_next_tool(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);

        $first = $this->listen(HookType::ToolFinished);
        $second = $this->listen(HookType::ToolFinished);

        $this->assertStringContainsString(self::TEXT, $first->context);
        $this->assertStringNotContainsString(self::TEXT, $second->context);
        $this->assertSame([], $this->inboxes()->unreadMessageIdsOf($this->inboxId, $this->agent));
    }

    public function test_a_message_that_came_after_the_last_tool_keeps_the_agent_working(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);

        $first = $this->listen(HookType::StopRequested);
        $second = $this->listen(HookType::StopRequested);

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertStringContainsString(self::TEXT, $first->reason->get());
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_message_in_another_inbox_waits_for_a_turn_there(): void
    {
        $second = $this->inboxes()->create(CreateInboxData::from(['label' => 'Second']), [
            $this->actor(),
            $this->agent,
        ]);

        $this->startTurnIn($this->inboxId);

        $this->write($second->id);

        $response = $this->listen(HookType::ToolFinished);

        $this->assertStringNotContainsString(self::TEXT, $response->context);
        $this->assertCount(1, $this->inboxes()->unreadMessageIdsOf($second->id, $this->agent));
    }

    public function test_a_message_written_while_no_turn_runs_is_left_for_its_turn(): void
    {
        $this->write($this->inboxId);

        $this->assertStringNotContainsString(self::TEXT, $this->listen(HookType::ToolFinished)->context);
    }

    public function test_a_message_deleted_before_it_reached_the_agent_lets_it_stop(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested)->decision);
    }

    public function test_only_the_message_that_is_still_there_reaches_the_agent(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);

        $this->write($this->inboxId, self::SECOND_TEXT);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $context = $this->listen(HookType::ToolFinished)->context;

        $this->assertStringContainsString(self::SECOND_TEXT, $context);
        $this->assertStringNotContainsString(self::TEXT, $context);
    }

    public function test_an_agent_removed_from_the_inbox_during_its_turn_is_let_go(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);
        $this->inboxes()->removeMember($this->inboxId, $this->agent);

        $response = $this->listen(HookType::StopRequested);

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    public function test_an_agent_in_the_inbox_replies_a_message(): void
    {
        $this->letRepliesRun();

        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));

        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);

        $question = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => self::QUESTION]));

        $replies = $this->messagesWrittenBy($inbox->id, $agentActor->getKey());

        $this->assertCount(1, $replies);
        $this->assertSame('apple', $replies[0]->body);
        $this->assertSame($question->id, $replies[0]->replies_to_message_id->get());

        $this->assertDatabaseHas('agent_sessions', [
            'actor_id' => $agentActor->getKey(),
            'driver' => StreamJsonDriver::key(),
        ]);

        $this->assertSame([], $inboxes->unreadMessageIdsOf($inbox->id, $agentActor));
    }

    public function test_a_message_the_agent_read_already_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(ProgramLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $this->asActor($agent, fn () => $inboxes->read($inbox->id, $inboxes->unreadMessageIdsOf($inbox->id, $agent)));

        $this->app->call([new ReplyToMessage($agent->getKey(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_reply_queued_before_the_inbox_was_deleted_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(ProgramLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $inboxes->delete($inbox->id);

        $this->app->call([new ReplyToMessage($agent->getKey(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_a_reply_queued_before_the_agent_left_the_inbox_starts_no_turn(): void
    {
        $this->letRepliesRun();

        Queue::fake();

        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(ProgramLauncher::class, $launcher);

        $inboxes = $this->domain(InboxesApi::class);
        $agent = $this->newActor();
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $inboxes->removeMember($inbox->id, $agent);

        $this->app->call([new ReplyToMessage($agent->getKey(), $inbox->id, $message->id), 'handle']);

        $this->assertSame([], $launcher->starts);
    }

    public function test_one_turn_replies_to_every_message_that_waits_whichever_job_runs_first(): void
    {
        $this->letRepliesRun();

        $launcher = $this->programForTwoMessages();

        $this->app->instance(ProgramLauncher::class, $launcher);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        foreach (array_reverse($messageIds) as $messageId) {
            $this->app->call([new ReplyToMessage($agent->getKey(), $inboxId, $messageId), 'handle']);
        }

        $this->assertCount(1, $launcher->starts);
        $this->assertSame([], $this->domain(InboxesApi::class)->unreadMessageIdsOf($inboxId, $agent));

        $replyTargets = array_map(static fn (Message $message): string => $message->replies_to_message_id->getOrElse(''), $this->messagesWrittenBy($inboxId, $agent->getKey()));

        $this->assertContains($messageIds[1], $replyTargets);

        $this->assertSame([TurnDeliveryStatus::Accepted], TurnDelivery::query()->get()->pluck('status')->all());
    }

    public function test_messages_whose_program_never_started_stay_unread_and_undelivered(): void
    {
        $this->letRepliesRun();

        $launcher = $this->createStub(ProgramLauncher::class);

        $launcher->method('programImageFor')->willReturn(None::create());
        $launcher->method('start')->willThrowException(new RuntimeException('The image is gone.'));

        $this->app->instance(ProgramLauncher::class, $launcher);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $this->assertThrows(fn () => $this->app->call([
            new ReplyToMessage($agent->getKey(), $inboxId, $messageIds[1]),
            'handle',
        ]), RuntimeException::class);

        $this->assertSame($messageIds, $this->domain(InboxesApi::class)->unreadMessageIdsOf($inboxId, $agent));
        $this->assertSame(0, TurnDelivery::query()->count());
    }

    public function test_messages_a_turn_left_being_handed_over_are_never_handed_over_again_by_themselves(): void
    {
        $this->letRepliesRun();

        $launcher = $this->programForTwoMessages();

        $this->app->instance(ProgramLauncher::class, $launcher);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $observation = DeliveryObservation::from([
            'causeKey' => "inbox:{$inboxId}:{$messageIds[1]}",
            'messageIds' => $messageIds,
            'status' => TurnDeliveryStatus::Sending,
        ]);

        $this->dispatch(new RecordTurnDeliveryCommand($agent->getKey(), $inboxId, $observation));

        $this->app->call([new ReplyToMessage($agent->getKey(), $inboxId, $messageIds[1]), 'handle']);

        $this->assertCount(0, $launcher->starts);
        $this->assertSame($messageIds, $this->domain(InboxesApi::class)->unreadMessageIdsOf($inboxId, $agent));
    }

    public function test_a_message_that_comes_in_while_the_program_starts_keeps_waiting(): void
    {
        $this->letRepliesRun();

        $inboxes = $this->domain(InboxesApi::class);

        [$agent, $inboxId, $messageIds] = $this->agentWithTwoMessages();

        $user = $this->current()->actor();
        $write = fn () => $inboxes->createMessage($inboxId, CreateMessageData::from(['body' => 'Wait']));
        $work = fn () => $this->asActor($user, $write);

        $this->app->instance(ProgramLauncher::class, new WorkingLauncher($this->programForTwoMessages(), $work));

        $this->app->call([new ReplyToMessage($agent->getKey(), $inboxId, $messageIds[0]), 'handle']);

        $waitingIds = $inboxes->unreadMessageIdsOf($inboxId, $agent);

        $this->assertCount(1, $waitingIds);
        $this->assertNotContains($waitingIds[0], $messageIds);
    }

    /**
     * An agent in an inbox with two messages of a user that wait for it, the jobs that answer them held back.
     *
     * @return array{Actor, string, list<string>}
     */
    private function startTurnIn(string $inboxId): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->agent->getKey(), InboxSubject::of($inboxId), DriverRun::hashOf('token'), StreamJsonDriver::class, None::create()));
    }

    private function write(string $inboxId, string $body = self::TEXT): string
    {
        return $this->inboxes()->createMessage($inboxId, CreateMessageData::from(['body' => $body]))->id;
    }

    private function listen(HookType $type): HookResponse
    {
        $call = new HookCall($type->value, 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->asActor($this->agent, fn () => $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call)));
    }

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

    private function agentWithTwoMessages(): array
    {
        Queue::fake();

        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agent]);
        $first = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $second = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => self::QUESTION]));

        return [
            $agent,
            $inbox->id,
            [
                $first->id,
                $second->id,
            ],
        ];
    }

    public function test_an_agent_replying_a_reply_gets_the_replied_message_as_a_quote(): void
    {
        $this->letRepliesRun();

        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-reply.jsonl');

        $this->app->instance(ProgramLauncher::class, RecordedProgram::fromFile($recording));

        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user]);
        $replied = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Which fruit?']));

        $this->travel(1)->seconds();

        $inboxes->addMember($inbox->id, $agentActor);

        $reply = CreateMessageData::from(['body' => self::QUESTION]);

        $inboxes->createReply($inbox->id, new Some($replied->id), $reply);

        $this->assertContains('apple', $this->bodiesWrittenBy($inbox->id, $agentActor->getKey()));
    }

    /**
     * The recorded program that writes apple, given a greeting before its question.
     */
    private function programForTwoMessages(): RecordedProgram
    {
        $recording = File::get(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $recorded = str_replace(self::QUESTION, 'Hello\\\\n\\\\n'.self::QUESTION, $recording);
        $path = storage_path('framework/testing/recording-'.uniqid());

        File::put($path, $recorded);

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        return RecordedProgram::fromFile($path);
    }
}
