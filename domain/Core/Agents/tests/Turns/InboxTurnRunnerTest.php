<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionSettings;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\TryTurnAgain;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InboxTurnRunner::class)]
final class InboxTurnRunnerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsOutsiders;
    use StartsBackgroundProcesses;

    /**
     * What the agent wrote on the way to its answer.
     */
    private const string ON_THE_WAY = 'I open the key file.';

    public function test_a_user_alone_gets_all_an_agent_wrote_in_its_turn(): void
    {
        $bodies = $this->bodiesAfterTurnWith($this->actor(), new Some('Port 8080.'));

        $this->assertSame([self::ON_THE_WAY, 'Port 8080.'], $bodies);
    }

    public function test_where_someone_of_another_journal_reads_along_only_the_closing_words_are_written(): void
    {
        $bodies = $this->bodiesAfterTurnWith($this->outsider(), new Some('Port 8080.'));

        $this->assertSame(['Port 8080.'], $bodies);
    }

    public function test_where_someone_of_another_journal_reads_along_a_turn_without_closing_words_writes_nothing(): void
    {
        $this->assertSame([], $this->bodiesAfterTurnWith($this->outsider(), None::create()));
    }

    public function test_a_turn_nobody_asked_for_that_adds_nothing_writes_nothing(): void
    {
        $nothingNew = new Some(TurnReply::NOTHING_NEW);

        $this->assertSame([], $this->bodiesAfterTurnWith($this->actor(), $nothingNew, onTheWay: []));
    }

    public function test_a_turn_that_only_says_it_is_done_writes_nothing_also_to_who_asked(): void
    {
        $user = $this->actor();
        $nothingNew = new Some(TurnReply::NOTHING_NEW);

        $bodies = $this->bodiesAfterTurnWith($user, $nothingNew, onTheWay: [], question: new Some('Close the port.'));

        $this->assertSame(['Close the port.'], $bodies);
    }

    public function test_what_a_turn_wrote_before_it_says_it_is_done_is_the_answer(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some(TurnReply::NOTHING_NEW),
            onTheWay: ['I look.', 'Port 8080.'],
            question: new Some('Which port?'),
        );

        $this->assertSame(['Which port?', 'I look.', 'Port 8080.'], $bodies);
    }

    public function test_a_turn_that_only_says_it_is_done_after_what_it_wrote_on_the_way_writes_nothing(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some(TurnReply::NOTHING_NEW),
            onTheWay: [],
            question: new Some('Which port?'),
            written: new Some('Port 8080.'),
        );

        $this->assertSame(['Which port?', 'Port 8080.'], $bodies);
    }

    public function test_a_turn_that_only_says_it_is_done_after_a_reaction_writes_nothing(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some(TurnReply::NOTHING_NEW),
            onTheWay: [],
            question: new Some('Thanks!'),
            reaction: new Some(Reaction::Heart),
        );

        $this->assertSame(['Thanks!'], $bodies);
    }

    public function test_an_answer_after_more_work_is_kept_also_when_the_agent_already_said_it_would_look(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some('Port 8080.'),
            onTheWay: [],
            question: new Some('Which port?'),
            sent: new Some('I look it up.'),
        );

        $this->assertSame(['Which port?', 'I look it up.', 'Port 8080.'], $bodies);
    }

    public function test_words_that_only_follow_the_reply_the_agent_had_just_sent_are_written_nowhere(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            None::create(),
            onTheWay: ['It is port 8080, as I wrote.'],
            question: new Some('Which port?'),
            sent: new Some('Port 8080.'),
        );

        $this->assertSame(['Which port?', 'Port 8080.'], $bodies);
    }

    public function test_an_answer_sent_and_then_closed_with_in_the_same_words_stands_once(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some('Port 8080.'),
            onTheWay: [],
            question: new Some('Which port?'),
            sent: new Some('Port 8080.'),
        );

        $this->assertSame(['Which port?', 'Port 8080.'], $bodies);
    }

    public function test_a_turn_the_driver_ends_as_failed_says_why_and_its_messages_wait_to_be_sent_again(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->sharedInbox($user, $agent)->id;
        $messageId = $this->domain(InboxesApi::class)->send($inboxId, 'Which port?')->id;
        $failed = new TurnFailed($this->runOf($agent, $inboxId), words: new Some('You are out of tokens.'));

        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willThrowException($failed);

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', [$messageId => 1]);

        $delivery = TurnDelivery::query()->forActorId($agent->actorId())->sole();

        $this->assertSame([$messageId], $delivery->message_ids);
        $this->assertSame(TurnDeliveryStatus::Waiting, $delivery->status);
        $this->assertSame('You are out of tokens.', $delivery->reason->get());
        $this->assertTrue($runner->hasFailedStart($agent->actorId(), $inboxId));
    }

    public function test_an_agent_that_wrote_to_one_on_a_used_up_account_reads_what_to_do_and_a_user_sees_why(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->actor();

        $writer = $this->agentActor();
        $agent = $this->agentActor();
        $inboxId = $this->sharedInbox($writer, $agent)->id;
        $words = "You've hit your session limit · resets 3pm";
        $send = fn (): string => $this->domain(InboxesApi::class)->send($inboxId, 'Which port?')->id;
        $messageId = $this->asActor($writer, $send);
        $failed = new TurnFailed($this->runOf($agent, $inboxId), words: new Some($words));

        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willThrowException($failed);

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', [$messageId => 1]);

        $start = AgentStart::query()->forActorId($agent->actorId())->inInbox($inboxId)->sole();

        $this->assertDatabaseHas('messages', ['body' => __('agents.starts.failure.provider_stopped')]);
        $this->assertDatabaseMissing('messages', ['body' => $words]);
        $this->assertSame($words, $start->failure->get()->reason);
    }

    #[TestWith(['typed', false])]
    #[TestWith(['written in their name', true])]
    #[TestWith(['of an agent', true])]
    public function test_only_a_message_a_user_typed_starts_a_turn_without_the_chats_of_the_one_before(
        string $message,
        bool $goesOn,
    ): void {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxId = $this->sharedInbox($user, $agent)->id;
        $other = $this->agentActor();
        $writer = $message === 'of an agent' ? $other : $user;

        $this->domain(InboxesApi::class)->addMember($inboxId, $other->actorId());

        $send = new CreateMessageCommand($inboxId, CreateMessageData::new('Go.'), isFromPage: $message === 'typed');
        $messageId = $this->asActor($writer, fn (): string => $this->dispatch($send)->id);
        $before = $this->workInRun($agent, $inboxId);

        $this->dispatch(new AddRunSubjectsCommand($before->id, ['another chat']));

        $added = [];
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturnCallback(
            static function (Actor $actor, SessionSettings $settings) use (&$added): Option {
                $added = $settings->addedSubjects;

                return new None();
            },
        );

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $runner->run($agent->actorId(), $inboxId, $settings, 'Go.', [$messageId => 1]);

        $this->assertSame($goesOn, in_array('another chat', $added, true));
    }

    public function test_a_refused_sign_in_has_the_turn_run_again_on_an_account_that_works(): void
    {
        Queue::fake([ReplyToMessage::class, TryTurnAgain::class]);

        $user = $this->actor();
        $spare = $this->codexAccount('Spare');
        $own = $this->codexAccount('Own');
        $agent = Agent::query()->findOrFail($this->agentOn($own)->id);
        $inboxId = $this->sharedInbox($user, $agent->actor)->id;
        $messageId = $this->domain(InboxesApi::class)->send($inboxId, 'Which port?')->id;
        $origin = $this->runOf($agent->actor, $inboxId, AppServerDriver::class);
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturnCallback(function () use ($own, $origin): never {
            $this->dispatch(new RecordRefusedSignInCommand($own));

            throw new TurnFailed($origin, refusedAccountId: new Some($own));
        });

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actor_id, $inboxId);

        $runner->run($agent->actor_id, $inboxId, $settings, 'Which port?', [$messageId => 1]);

        $refusal = __('core.engine.drivers.accounts.refused.sign_in_refused', ['provider' => 'Codex', 'label' => 'Own']);

        $this->assertSame($spare, $agent->refresh()->account_id);
        $this->assertContains($refusal, $this->bodiesIn($inboxId));
        Queue::assertPushed(TryTurnAgain::class, 1);
    }

    public function test_an_answer_stands_whole_above_the_messages_that_came_while_the_agent_wrote_it(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($user, $agent)->id;
        $origin = $this->runOf($agent, $inboxId);
        $texts = $this->app->make(RunTextLog::class);

        $this->freezeSecond();

        $questionId = $inboxes->send($inboxId, 'Which port?')->id;

        $sendBetween = function (string $words) use ($inboxes, $inboxId, $user): void {
            $this->travel(100)->milliseconds();
            $this->asActor($user, static fn () => $inboxes->send($inboxId, $words));
            $this->travel(100)->milliseconds();
        };

        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturnCallback(
            function () use ($origin, $texts, $sendBetween): Option {
                $this->travel(100)->milliseconds();

                $texts->keep($origin, RunTextPieceData::new('text-1', 0, 'Port '));

                $sendBetween('Or is it closed?');

                $texts->keep($origin, RunTextPieceData::new('text-1', 1, '80'));

                $sendBetween('Tell me soon.');

                $texts->keep($origin, RunTextPieceData::new('text-1', 2, '80.'));

                return new Some(new TurnReply($origin, ['Port 8080.'], new Some('Port 8080.')));
            },
        );

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor(
            $agent,
            static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', [$questionId => 1]),
        );

        $this->assertSame(
            ['Which port?', 'Port 8080.', 'Or is it closed?', 'Tell me soon.'],
            $this->bodiesIn($inboxId),
        );
    }

    public function test_where_someone_from_outside_reads_the_answer_keeps_what_came_during_the_turn(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($this->outsider(), $user, $agent)->id;
        $origin = $this->runOf($agent, $inboxId);
        $askedId = $this->asActor($user, static fn (): string => $inboxes->send($inboxId, 'Make the contract.')->id);
        $laterId = '';

        $sessions = $this->createStub(SessionRunner::class);
        $sessions->method('request')->willReturnCallback(
            function () use ($agent, $user, $inboxes, $inboxId, $askedId, $origin, &$laterId): Option {
                $prompt = "[inbox={$inboxId}, message={$askedId}, from=Ada]\nMake the contract.";
                $call = new HookCall('UserPromptSubmit', ['prompt' => $prompt], ToolType::Other);
                $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

                $laterId = $this->asActor($user, static fn (): string => $inboxes->send($inboxId, '4,200.')->id);
                $this->asActor($agent, static fn () => $inboxes->read([$inboxId], [$laterId => 1]));

                return new Some(new TurnReply($origin, ['The contract is ready.'], new Some('The contract is ready.')));
            },
        );
        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor($agent, static fn () => $runner->run(
            $agent->actorId(),
            $inboxId,
            $settings,
            'Make the contract.',
            [$askedId => 1],
        ));

        $turnIds = (string) DB::table('messages')->where('body', 'The contract is ready.')->value('turn_ids');

        $this->assertEqualsCanonicalizing([$askedId, $laterId], json_decode($turnIds, true));
    }

    public function test_a_line_of_a_subagent_read_during_the_turn_gets_no_answer(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $child = $this->childOf($agent);
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($user, $agent)->id;
        $sharedId = $inboxes->findFirst(InboxFilters::forActor($child))->get()->id;
        $origin = $this->runOf($agent, $inboxId);
        $question = $this->asActor($user, static fn () => $inboxes->send($inboxId, 'Which port?'));

        $line = $this->asActor($child, static fn () => $inboxes->send($sharedId, 'I read the tests.'));

        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturnCallback(
            function () use ($agent, $inboxes, $line, $origin, $sharedId): Option {
                $this->asActor($agent, static fn () => $inboxes->read([$sharedId], [$line->id => $line->version]));

                return new Some(new TurnReply($origin, [self::ON_THE_WAY, 'Port 8080.'], new Some('Port 8080.')));
            },
        );

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);
        $request = [$question->id => $question->version];

        $this->asActor(
            $agent,
            static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', $request),
        );

        $this->assertSame(['Which port?', self::ON_THE_WAY, 'Port 8080.'], $this->bodiesIn($inboxId));
        $this->assertSame(['Read the tests.', 'I read the tests.'], $this->bodiesIn($sharedId));
    }

    /**
     * @param  bool  $isWaiting  whether the child agent waits for a command when its turn ends
     * @param  string  $words  the words it ends its turn with
     * @param  list<string>  $expected  what stands in the inbox of them
     * @param  string  $driver
     */
    #[TestWith([true, 'I wait for the tests.', ['I wait for the tests.']])]
    #[TestWith([false, 'The routes are fine.', ['The routes are fine.']])]
    #[TestWith([true, 'I wait for the tests.', ['I wait for the tests.'], AppServerDriver::class])]
    #[TestWith([true, 'Done.', []])]
    #[TestWith([true, '![reply:inbox=INBOX] The first half is in.', ['The first half is in.']])]
    public function test_the_words_a_child_ends_its_turn_with_are_its_report_unless_it_waits(
        bool $isWaiting,
        string $words,
        array $expected,
        string $driver = StreamJsonDriver::class,
    ): void {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        [$parent, $child, $inboxId] = $family = $this->assignedFamily();

        if ($isWaiting) {
            $processId = $this->backgroundProcessOf($child, $inboxId, 'the test suite', 'npm test');
            $command = new AwaitProcessCommand($processId, new Some($inboxId));

            $this->asActor($child, fn () => $this->dispatch($command));
        }

        $this->endWorkTurnWith($family, str_replace('INBOX', $inboxId, $words), $driver);

        $this->assertEqualsCanonicalizing(['Read the routes.', ...$expected], $this->bodiesIn($inboxId));

        $isNarration = $isWaiting && ! str_contains($words, '![reply');
        $unread = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::inInbox($inboxId)->unreadBy($parent)->narration(),
        );

        $this->assertSame($isNarration ? $expected : [], $this->narrationIn($inboxId));
        $this->assertCount(0, $unread);
    }

    /**
     * @param  string  $inboxId
     * @return list<string>
     */
    private function narrationIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->narration())
            ->pluck('body')
            ->values()
            ->all();
    }

    public function test_a_child_that_waits_still_answers_where_a_user_reads_along(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        [, $child, $inboxId] = $family = $this->assignedFamily();

        $this->domain(InboxesApi::class)->addMember($inboxId, $this->actor()->actorId());

        $processId = $this->backgroundProcessOf($child, $inboxId, 'the test suite', 'npm test');
        $command = new AwaitProcessCommand($processId, new Some($inboxId));

        $this->asActor($child, fn () => $this->dispatch($command));
        $this->endWorkTurnWith($family, 'I wait for the tests.');

        $this->assertContains('I wait for the tests.', $this->bodiesIn($inboxId));
    }

    public function test_an_agent_nobody_gave_work_keeps_all_its_words_while_it_waits(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $agent = $this->agentActor();
        $inboxId = $this->sharedInbox($this->outsider(), $agent)->id;
        $processId = $this->backgroundProcessOf($agent, $inboxId, 'the test suite', 'npm test');
        $command = new AwaitProcessCommand($processId, new Some($inboxId));

        $this->asActor($agent, fn () => $this->dispatch($command));

        $reply = new TurnReply($this->runOf($agent, $inboxId), ['I wait.'], new Some('I wait.'));
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturn(new Some($reply));

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor($agent, static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Go on.', []));

        $this->assertContains('I wait.', $this->bodiesIn($inboxId));
    }

    public function test_the_report_of_a_child_answers_its_parent_also_after_an_answer_in_an_earlier_turn(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [, $child, $inboxId, $briefId] = $family = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'The first half is in.', $briefId));
        $this->travel(1)->minutes();
        $this->recordEvents();
        $this->endWorkTurnWith($family, 'All of it is in.');

        $this->assertRaised(
            MessageCreated::class,
            static fn (MessageCreated $written): bool => $written->originalBody === 'All of it is in.'
                && $written->repliesToMessageId->select($briefId)->isDefined(),
        );
    }

    /**
     * Runs a turn of the child agent about its work that ends with the words.
     *
     * @param  array{Actor, Actor, string, string}  $family  as assignedFamily gives it
     * @param  string  $words
     * @param  class-string<Driver>  $driver
     */
    private function endWorkTurnWith(array $family, string $words, string $driver = StreamJsonDriver::class): void
    {
        [, $child, $inboxId, $briefId] = $family;

        $reply = new TurnReply($this->runOf($child, $inboxId, $driver), [$words], new Some($words));
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturn(new Some($reply));

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($child->actorId(), $inboxId);

        $this->asActor(
            $child,
            static fn () => $runner->run($child->actorId(), $inboxId, $settings, 'Read the routes.', [$briefId => 1]),
        );
    }

    public function test_a_turn_stopped_just_as_it_was_finished_stands_in_the_chat_once(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some('Port 8080.'),
            onTheWay: [],
            shownAtStop: new Some('Port 8080.'),
        );

        $this->assertSame(['Port 8080.'], $bodies);
    }

    public function test_the_answer_of_a_stopped_turn_is_written_when_nothing_of_it_was_shown(): void
    {
        $bodies = $this->bodiesAfterTurnWith(
            $this->actor(),
            new Some('Port 8080.'),
            onTheWay: [],
            shownAtStop: new Some('I look.'),
        );

        $this->assertSame(['I look.', 'Port 8080.'], $bodies);
    }

    /**
     * What stands in the inbox the agent shares with the other one, after a turn that closed with the words.
     *
     * @param  Actor  $other
     * @param  Option<string>  $closingWords
     * @param  list<string>  $onTheWay  what the agent wrote before its closing words
     * @param  Option<string>  $question  what the other one asked before the turn
     * @param  Option<string>  $shownAtStop  what the agent had shown when a user stopped the turn; none for one nobody stopped
     * @param  Option<Reaction>  $reaction  what the agent reacted with to the question
     * @param  Option<string>  $written  what stands in the inbox from the agent already
     * @param  Option<string>  $sent  what the agent answered the question with itself during the turn
     * @return list<string>
     */
    private function bodiesAfterTurnWith(
        Actor $other,
        Option $closingWords,
        array $onTheWay = [self::ON_THE_WAY],
        Option $question = new None(),
        Option $shownAtStop = new None(),
        Option $reaction = new None(),
        Option $written = new None(),
        Option $sent = new None(),
    ): array {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($other, $agent)->id;
        $origin = $this->runOf($agent, $inboxId);

        $requestIds = [];

        foreach ($question as $words) {
            $requestIds[$this->asActor($other, static fn (): string => $inboxes->send($inboxId, $words)->id)] = 1;
        }

        foreach ($reaction as $given) {
            $reactedId = (string) array_key_first($requestIds);

            $this->asActor($agent, static fn () => $inboxes->addReaction($inboxId, $reactedId, $given));
        }

        foreach ($written as $words) {
            $this->asActor($agent, static fn () => $inboxes->send($inboxId, $words));
        }

        $texts = [...$onTheWay, ...$closingWords];
        $sessions = $this->createStub(SessionRunner::class);

        $reply = new Some(new TurnReply($origin, $texts, $closingWords));
        $answeredId = Option::fromValue(array_key_first($requestIds));

        $sessions->method('request')->willReturnCallback(
            function () use ($agent, $inboxes, $inboxId, $sent, $answeredId, $reply): Option {
                foreach ($sent as $words) {
                    $this->asActor($agent, static fn () => $inboxes->send($inboxId, $words, $answeredId));
                }

                return $reply;
            },
        );

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        foreach ($shownAtStop as $words) {
            $this->app->instance(DockerService::class, new SeenDocker());

            $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new('text', 0, $words));

            $this->dispatch(new StopDriverRunCommand($origin->runId));
            $this->dispatch(new EndDriverRunCommand($origin->runId));
        }

        $this->asActor($agent, static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', $requestIds));

        return $this->bodiesIn($inboxId);
    }

    public function test_closing_words_with_a_command_are_not_lost_after_a_reply_during_the_turn(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $other = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($other, $agent)->id;
        $origin = $this->runOf($agent, $inboxId);
        $question = $this->asActor($other, static fn () => $inboxes->send($inboxId, 'Ready?'));

        $this->asActor($agent, static fn () => $inboxes->send($inboxId, 'On it.', new Some($question->id)));

        $words = "![reply:inbox={$inboxId},message={$question->id}] Done.";
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturn(new Some(new TurnReply($origin, [$words], new Some($words))));

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor($agent, static fn () => $runner->run(
            $agent->actorId(),
            $inboxId,
            $settings,
            'Ready?',
            [$question->id => 1],
        ));

        $this->assertSame(['Ready?', 'On it.', 'Done.'], $this->bodiesIn($inboxId));
    }

    /**
     * What stands in the inbox, from the top down.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->first(20))
            ->pluck('body')
            ->values()
            ->all();
    }

    /**
     * The turn of the agent in the inbox.
     *
     * @param  Actor  $agent
     * @param  string  $inboxId
     * @param  class-string<Driver>  $driver
     * @return RunOrigin
     */
    private function runOf(Actor $agent, string $inboxId, string $driver = StreamJsonDriver::class): RunOrigin
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            InboxSubject::of($inboxId),
            DriverRun::hashOf('token'),
            $driver,
        ));

        return DriverRun::query()->findOrFail($run->id)->origin();
    }
}
