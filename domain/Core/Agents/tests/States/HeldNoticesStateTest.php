<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StackWalk;
use App\Engine\States\StateBuilder;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HeldNoticeData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartForHeldNotices;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HeldNoticesState::class)]
final class HeldNoticesStateTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAssignments;
    use SeedsInbox;
    use SeedsOutsiders;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_held_work_wakes_the_driver_once_and_comes_at_its_next_tool(): void
    {
        $actorId = $this->agentActor()->actorId();

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $expected = JournalPrompt::of(__('agents.prompts.message_waiting'));
        $actual = $this->wakeOf($actorId)->context->getOrElse('');

        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());
        $this->assertStringContainsString($data->text, $this->toolRequestOf($actorId)->context->getOrElse(''));
        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());
    }

    public function test_a_prompt_gives_the_notices_that_fit_and_the_others_stay_held(): void
    {
        $actorId = $this->agentActor()->actorId();

        $texts = [
            'notice:1' => str_repeat('a', 3_900),
            'notice:2' => str_repeat('b', 3_900),
            'notice:3' => str_repeat('c', 3_900),
        ];

        foreach ($texts as $source => $text) {
            $this->dispatch(new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new($source, $text)));
        }

        $first = $this->promptOf($actorId, 'Go on.');
        $second = $this->promptOf($actorId, 'Go on.');

        $this->assertStringContainsString($texts['notice:2'], $first);
        $this->assertStringNotContainsString($texts['notice:3'], $first);
        $this->assertStringContainsString($texts['notice:3'], $second);
        $this->assertStringNotContainsString($texts['notice:2'], $second);
    }

    public function test_the_same_words_held_again_later_are_given_again(): void
    {
        $actorId = $this->agentActor()->actorId();
        $command = new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('notice:1', 'The build failed.'));

        $this->dispatch($command);

        $first = $this->textKeysOf($actorId);

        $this->toolRequestOf($actorId);

        $this->dispatch($command);

        $second = $this->textKeysOf($actorId);

        // The program that answers a tool gives a text of a name it gave before no second time.
        $this->assertCount(1, $first);
        $this->assertCount(1, $second);
        $this->assertNotSame($first, $second);
    }

    public function test_a_wake_for_other_news_than_a_message_says_so(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->dispatch(
            new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('notice:1', 'Your process ended.')),
        );

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.news_waiting')),
            $this->wakeOf($actorId)->context->getOrElse(''),
        );
    }

    public function test_news_that_names_no_record_wakes_the_agent_too(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->dispatch(
            new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('journal-errors', '2 new errors.')),
        );

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.news_waiting')),
            $this->wakeOf($actorId)->context->getOrElse(''),
        );
    }

    public function test_an_agent_that_was_stopped_wakes_for_a_message_and_for_no_other_news(): void
    {
        $actorId = $this->agentActor()->actorId();
        $tokenHash = DriverRun::hashOf('token');

        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, DriverRunType::Terminal),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->dispatch(
            new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('notice:1', 'Your process ended.')),
        );

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());
        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());

        $this->assertStringContainsString(
            'Your process ended.',
            $this->toolRequestOf($actorId)->context->getOrElse(''),
        );

        $this->dispatch(
            new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('message:7', 'Message 7 waits.')),
        );

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.message_waiting')),
            $this->wakeOf($actorId)->context->getOrElse(''),
        );
    }

    public function test_an_agent_stopped_while_its_work_goes_on_wakes_for_other_news(): void
    {
        $actorId = $this->agentActor()->actorId();
        $tokenHash = DriverRun::hashOf('token');

        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, DriverRunType::Terminal),
        );

        $this->dispatch(new StopDriverRunCommand($run->id, StoppedWork::Paused));

        $this->dispatch(
            new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('notice:1', 'Your process ended.')),
        );

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.news_waiting')),
            $this->wakeOf($actorId)->context->getOrElse(''),
        );
    }

    public function test_a_wake_for_a_message_starts_the_turn_anew_and_one_for_news_goes_on_with_the_turn_before(): void
    {
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'chat');

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));

        $this->dispatch(
            new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('process:7', 'It ended.')),
        );

        $this->promptOf($agent->actorId(), JournalPrompt::of(__('agents.prompts.news_waiting')));

        $this->assertSame([$run->subject, 'another chat'], $run->refresh()->subjects());

        $wake = JournalPrompt::of(__('agents.prompts.message_waiting'));
        $user = $this->actor();
        $stranger = $this->actor();
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $elsewhere = $this->openInbox('Elsewhere', [$stranger, $agent]);
        $run = $this->workInRun($agent, $chat->id);

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        $this->holdMessage($agent, $user, $chat->id, isFromPage: false);
        $this->promptOf($agent->actorId(), $wake);
        $this->holdMessage($agent, $stranger, $elsewhere->id, isFromPage: true);
        $this->promptOf($agent->actorId(), $wake);

        $this->assertContains('another chat', $run->refresh()->subjects());

        $this->holdMessage($agent, $user, $chat->id, isFromPage: true);
        $this->promptOf($agent->actorId(), $wake);

        $this->assertNotContains('another chat', $run->refresh()->subjects());
    }

    /**
     * Holds the notice of a new message the writer sends in the chat, typed on its page or not.
     */
    private function holdMessage(Actor $agent, Actor $writer, string $inboxId, bool $isFromPage): void
    {
        $command = new CreateMessageCommand($inboxId, CreateMessageData::new('Go.'), isFromPage: $isFromPage);
        $messageId = $this->asActor($writer, fn (): string => $this->dispatch($command)->id);
        $source = "message:{$messageId}";
        $data = HoldAgentNoticeData::new($source, 'A message waits.', $inboxId, 1, $writer->actorId());

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $data));
    }

    public function test_a_wake_the_driver_never_took_is_sent_again_after_a_minute(): void
    {
        $actorId = $this->agentActor()->actorId();

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $wake = JournalPrompt::of(__('agents.prompts.message_waiting'));

        $this->assertSame($wake, $this->wakeOf($actorId)->context->getOrElse(''));

        $this->travel(30)->seconds();

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());

        $this->travel(31)->seconds();

        $this->assertSame($wake, $this->wakeOf($actorId)->context->getOrElse(''));
    }

    public function test_a_notice_beside_a_refused_tool_stays_held_and_its_message_unread(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $data = HoldAgentNoticeData::new("message:{$message->id}", 'A message waits for you.', $inbox->id, 1);

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $data));

        $notices = [$data->source => new HeldNoticeData($data->text, new Some($inbox->id), new Some(1))->toArray()];

        $state = $this->app->make(StateBuilder::class)
            ->build(HeldNoticesState::class, ['heldNotices' => $notices], $agent->actorId());

        $refusingState = new BoxValidationState();

        $refusingState->forbiddenTool = 'Bash';

        $walk = $this->app
            ->make(StackWalk::class)
            ->requestStates([$state, $refusingState], HookType::ToolRequested, $this->toolCall());

        $this->assertSame(HookDecision::Deny, $walk->combined->decision());
        $this->assertSame($notices, $state->heldNotices);
        $this->assertSame([], $walk->messages);
    }

    public function test_words_held_for_a_turn_of_their_own_are_a_reason_to_wake(): void
    {
        $notices = ['message:7' => new HeldNoticeData('Read it.', needsOwnTurn: true)->toArray()];

        $state = $this->app->make(StateBuilder::class)
            ->build(HeldNoticesState::class, ['heldNotices' => $notices], $this->agentActor()->actorId());

        $this->assertTrue($state->hasReasonToWake());
    }

    public function test_a_message_changed_while_it_was_held_stays_unread(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', $this->actor(), $agent);
        $message = $inboxes->send($inbox->id, 'Hello');
        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($agent);
        $source = "message:{$message->id}";

        $this->dispatch(
            new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new($source, 'Hello', $inbox->id, 1)),
        );

        $this->dispatch(new UpdateMessageCommand($inbox->id, $message->id, UpdateMessageData::new('Goodbye')));

        $this->asActor($agent, fn (): HookResponse => $this->toolRequestOf($agent->actorId()));

        $this->assertSame([$message->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());

        $this->dispatch(
            new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new($source, 'Goodbye', $inbox->id, 2)),
        );

        $response = $this->asActor($agent, fn (): HookResponse => $this->toolRequestOf($agent->actorId()));

        $this->assertStringContainsString('Goodbye', $response->context->getOrElse(''));

        $this->assertSame([], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_held_work_of_a_deleted_message_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $data = HoldAgentNoticeData::new("message:{$message->id}", 'A message waits for you.', $inbox->id, 1);

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $data));
        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $haystack = $this->toolRequestOf($agent->actorId())->context->getOrElse('');

        $this->assertStringNotContainsString(
            $data->text,
            $haystack,
        );
    }

    public function test_held_work_of_an_inbox_the_actor_left_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $data = HoldAgentNoticeData::new("message:{$message->id}", 'A message waits for you.', $inbox->id, 1);

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $data));

        $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $agent->actorId()));

        $haystack = $this->toolRequestOf($agent->actorId())->context->getOrElse('');

        $this->assertStringNotContainsString(
            $data->text,
            $haystack,
        );
    }

    public function test_a_child_that_runs_in_the_driver_of_another_gets_its_own_notice_and_no_turn(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $notice = TextNotice::of($child->actorId, self::INBOX_ID, 'Your tests ended.');
        $data = HoldAgentNoticeData::new($notice->source(), $notice->text(), $notice->messageInboxId(), $notice->messageVersion());

        $this->dispatch(new StartWithNoticeCommand($notice->actorId(), $data));

        Queue::assertNotPushed(StartWithNotice::class);

        $this->assertStringNotContainsString(
            'Your tests ended.',
            $this->toolRequestOf($host->actorId)->context->getOrElse(''),
        );

        $this->assertStringContainsString(
            'Your tests ended.',
            $this->toolRequestOf($child->actorId)->context->getOrElse(''),
        );
    }

    public function test_news_starts_no_turn_of_a_new_agent_before_it_read_its_brief(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverMessage::class, StartWithNotice::class]);

        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $data = HoldAgentNoticeData::new('comment:1', 'A comment waits.');

        $this->dispatch(new StartWithNoticeCommand($child->actorId, $data));

        $this->app->call([new StartForHeldNotices(), 'handle']);

        Queue::assertPushedTimes(StartWithNotice::class, 1);
        $this->assertTrue($this->wakeOf($child->actorId)->context->isEmpty());

        $this->asActor($child, fn () => $this->dispatch(new ReadShownMessagesCommand([$inboxId], [$briefId => 1])));

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.news_waiting')),
            $this->wakeOf($child->actorId)->context->getOrElse(''),
        );
    }

    public function test_news_of_a_new_agent_whose_brief_was_deleted_waits_for_nothing(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverMessage::class, StartWithNotice::class]);

        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->dispatch(new HoldAgentNoticeCommand($child->actorId, HoldAgentNoticeData::new('task:1', 'A task.')));
        $this->dispatch(new DeleteMessageCommand($inboxId, $briefId));

        $this->assertSame(
            JournalPrompt::of(__('agents.prompts.news_waiting')),
            $this->wakeOf($child->actorId)->context->getOrElse(''),
        );
    }

    /**
     * The answer to the waiter beside the actor's driver asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::WakeRequested)));
    }

    public function test_a_message_of_a_chat_with_an_outsider_waits_for_a_turn_of_its_own(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->sharedInbox($this->outsider(), $this->actor(), $agent);

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), new HoldAgentNoticeData(
            'message:8',
            'Words from elsewhere.',
            new Some($inbox->id),
            new Some(1),
        )));

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('task:1', 'Own work.')));

        $duringTurn = $this->toolRequestOf($agent->actorId())->context->getOrElse('');

        $this->assertStringContainsString('Own work.', $duringTurn);
        $this->assertStringNotContainsString('Words from elsewhere.', $duringTurn);
        $this->assertStringNotContainsString('elsewhere', $this->promptOf($agent->actorId(), 'Go on.'));

        $woken = $this->promptOf($agent->actorId(), $this->wakeOf($agent->actorId())->context->get());

        $this->assertStringContainsString('Words from elsewhere.', $woken);
    }

    public function test_a_prompt_typed_in_a_chat_with_an_outsider_brings_no_other_notices(): void
    {
        $agent = $this->agentActor();
        $writer = $this->actor();
        $inbox = $this->sharedInbox($this->outsider(), $writer, $agent);

        $typed = new CreateMessageCommand($inbox->id, CreateMessageData::new('When is lunch?'), isFromPage: true);
        $messageId = $this->current()->actingAs($writer->actorId(), fn (): string => $this->dispatch($typed)->id);

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('task:1', 'Own work.')));

        $prompt = "[inbox={$inbox->id}, message={$messageId}, from=Ada]\nWhen is lunch?";

        $this->assertStringNotContainsString('Own work.', $this->promptOf($agent->actorId(), $prompt));
        $this->assertStringContainsString('Own work.', $this->promptOf($agent->actorId(), 'Go on.'));
    }

    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_a_notice_that_stands_in_the_prompt_comes_once_and_what_else_waits_comes_beside_it(
        string $provider,
    ): void {
        $actorId = $this->hostOn($provider)->actorId;

        $this->dispatch(new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('process-end:1', 'It ended.')));
        $this->dispatch(new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new('task:1', 'Own work.')));

        $this->assertSame('Own work.', $this->promptOf($actorId, 'It ended.'));
        $this->assertSame('', $this->promptOf($actorId, 'Go on.'));
    }

    /**
     * What the actor's driver adds to the prompt.
     */
    private function promptOf(string $actorId, string $prompt): string
    {
        $call = new HookCall('UserPromptSubmit', ['prompt' => $prompt], ToolType::Other);

        return $this->dispatch(new ListenHookCommand($actorId, $call))->context->getOrElse('');
    }

    /**
     * The names of the texts the agent's next tool brings, as they stand on its card.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function textKeysOf(string $actorId): array
    {
        $states = $this->app->make(KnownFrameReader::class)->heldBy(HeldNoticesState::class, [$actorId]);
        $keys = [];

        foreach ($states as $state) {
            foreach ($state->toolRules(new ToolCaller()) as $rule) {
                array_push($keys, ...$rule->key);
            }
        }

        return $keys;
    }

    /**
     * The answer to the actor's driver asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, $this->toolCall()));
    }

    /**
     * A request to use the shell.
     */
    private function toolCall(): HookCall
    {
        return new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
