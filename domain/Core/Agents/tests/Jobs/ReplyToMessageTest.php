<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunDeliveries;
use App\Http\Live\RecordsChanged;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\AnnounceHeldRestart;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Tests\Support\LetsAgentReply;
use Domain\Core\Agents\Tests\Support\LosesWorkers;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Drivers\ContainerRecordedLauncher;
use Tests\Engine\Fixtures\FirstImageSource;
use Tests\Engine\Fixtures\ImageSourcesDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\RecordedDriver;
use Tests\Support\WorkingLauncher;
use ValueError;

#[TestSubject(ReplyToMessage::class)]
final class ReplyToMessageTest extends AgentContainerTestCase
{
    use LetsAgentReply;
    use LosesWorkers;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        FirstImageSource::$offer = null;
        FirstImageSource::$keepsPins = false;

        $this->startChat();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ImageSourcesDomain::class];
    }

    #[DataProvider('resumeOutcomes')]
    public function test_a_chat_resumes_after_an_image_change(bool $canResume): void
    {
        $this->letAgentReplyFirst();
        $session = AgentSession::query()->sole();
        $sessionId = $session->provider_session_id;
        $previous = $session->driver_image->get();
        $candidate = 'sha256:updated-agent-image';
        $this->docker->heldImages['updated-agent-image'] = $candidate;
        $this->docker->output = "2.1.0 (Claude Code)\n";

        FirstImageSource::$offer = DriverImageData::from([
            ...$previous->toArray(),
            'imageDigest' => $candidate,
        ]);

        $name = new AgentContainer($this->agent->actorId())->name();
        $this->docker->endContainer($name);

        $this->letAgentReply(
            self::RESUMED_QUESTION,
            $this->driverResuming(...),
            function () use ($canResume, $candidate, $name): void {
                $image = $this->docker->inspectNamed($name)->get()->imageDigest;

                if (! $canResume && $image->select($candidate)->isDefined()) {
                    throw new RuntimeException('The driver could not resume.');
                }
            },
        );

        $kept = $session->refresh();
        $receipt = $kept->driver_image->get();
        $expectedImage = $canResume ? $candidate : $previous->imageDigest;

        $this->assertSame($sessionId, $kept->provider_session_id);
        $this->assertSame($expectedImage, $receipt->imageDigest);
        $this->assertSame($expectedImage, $this->docker->inspectNamed($name)->get()->imageDigest->get());
        $this->assertSame(['apple', 'apple'], $this->replies());
        $this->assertCount($canResume ? 4 : 5, $this->docker->startedContainers);
        $this->assertCount($canResume ? 3 : 4, $this->docker->removedContainers);
        $this->assertSame($canResume ? ImageResumeBlock::None : ImageResumeBlock::ResumeFailed, $receipt->resumeBlock);

        $first = $this->docker->startedContainers[0];
        $new = $this->docker->startedContainers[3];
        $this->assertEquals($first->mounts, $new->mounts);
    }

    /**
     * Whether the new image accepts the saved session before the prompt is sent.
     *
     * @return array<string, array{bool}>
     */
    public static function resumeOutcomes(): array
    {
        return ['resumed' => [true], 'refused' => [false]];
    }

    public function test_the_first_reply_stands_in_the_chat_and_its_user_is_told(): void
    {
        $this->letAgentReplyFirst();

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        Event::assertDispatched(
            RecordsChanged::class,
            fn (
                RecordsChanged $change,
            ): bool => in_array($this->user->actorId(), $change->userIds, true) && $change->group === 'MessageEvent',
        );
    }

    public function test_a_message_whose_worker_was_lost_before_the_prompt_is_answered_once(): void
    {
        $job = $this->sendMessage(self::QUESTION);
        $messageId = $this->messagesIn($this->inboxId)[0]->id;
        $prompt = self::presented($this->inboxId, $messageId, self::QUESTION);
        $recording = $this->driverShowing(self::RECORDING, self::QUESTION, $prompt);
        $launcher = new ContainerRecordedLauncher(
            $this->app->make(DockerDriverLauncher::class),
            $recording,
            static function (): void {},
        );

        $this->app->instance(DriverLauncher::class, $launcher);

        Exceptions::fake();

        $this->runLine($this->lineAfterLostWorker($job));

        Exceptions::assertNothingReported();

        $this->assertSame(['apple'], $this->replies());
        $this->assertDatabaseCount('driver_runs', 1);
    }

    public function test_a_turn_that_is_stopped_writes_no_reply_and_keeps_the_container(): void
    {
        $this->letAgentReplyFirst();

        $this->letAgentReply(
            'Which fruit word did you reply with first?',
            $this->driverResuming(...),
            fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->notEnded()->sole()->id)),
        );

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        $commands = array_merge(...array_map(
            static fn (array $exec): array => $exec['start']->command,
            $this->docker->execs,
        ));

        $this->assertContains('/usr/local/bin/journal-process-stop', $commands);
    }

    public function test_the_conversation_goes_on_in_a_new_container_after_a_restart_of_the_machine(): void
    {
        $this->letAgentReplyFirst();

        $this->docker->endContainer(new AgentContainer($this->agent->actorId())->name());
        $this->letAgentReply('Reply with that one word only.', $this->driverResuming(...));

        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertSame(['container-1'], $this->docker->removedContainers);
        $this->assertSame(['apple', 'apple'], $this->replies());
        $this->assertFalse(DriverRun::query()->notEnded()->exists());
    }

    /**
     * Answers the first message and records notifications in the chat.
     */
    private function letAgentReplyFirst(): void
    {
        Event::fake([RecordsChanged::class]);

        $this->letAgentReply(self::QUESTION, $this->driverShowing(self::RECORDING, self::QUESTION, ?));
    }

    public function test_what_an_agent_says_about_the_answer_of_another_agent_goes_to_its_user(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));
        $inboxes = $this->domain(InboxesApi::class);
        $sharedId = $this->openInbox('Fruit', [$this->agent, $other])->id;
        $queue = Queue::getFacadeRoot();

        Queue::fakeExcept([DeliverMessage::class]);

        $question = $this->asActor($this->agent, static fn () => $inboxes->send($sharedId, 'Which fruit?'));
        $questionId = new Some($question->id);
        $reply = $this->asActor($other, static fn () => $inboxes->send($sharedId, 'An apple.', $questionId));
        $job = Queue::pushed(ReplyToMessage::class)->last();

        Queue::swap($queue);

        $text = $this->app->make(MessageTextWriter::class)->textsOf($sharedId, [$reply->id], $this->agent)->text;
        $recording = $this->driverShowing(self::RECORDING, self::QUESTION, $text);

        $this->app->instance(DriverLauncher::class, new ContainerRecordedLauncher(
            $this->app->make(DockerDriverLauncher::class),
            $recording,
            static function (): void {},
        ));

        $this->app->call([$job, 'handle']);

        $this->assertSame(['apple'], $this->replies());
        $this->assertSame(['Which fruit?'], $this->bodiesWrittenBy($sharedId, $this->agent->actorId()));
    }

    public function test_an_agent_gets_a_message_it_read_once_more_while_it_owes_the_answer(): void
    {
        $job = $this->sendMessage(self::QUESTION);
        $read = new ReadMessagesCommand([$this->inboxId], [$job->messageId => 1]);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch($read));

        $presented = self::presented($this->inboxId, $job->messageId, self::QUESTION);
        $recordingOf = fn (): RecordedDriver => $this->driverShowing(self::RECORDING, self::QUESTION, $presented);

        $this->runWith($job, $recordingOf);

        $this->assertSame([], $this->replies());

        $owed = new ReplyToMessage($job->actorId, $job->inboxId, $job->messageId, isOwed: true);

        $this->runWith($owed, $recordingOf);

        $this->assertSame(['apple'], $this->replies());

        $this->runWith($owed, $recordingOf);

        $this->assertSame(['apple'], $this->replies());
    }

    public function test_a_first_start_goes_through_its_steps_and_the_next_turn_is_no_first_one(): void
    {
        $changes = [];
        $starts = [];

        Event::listen(AgentStartEvent::class, static function (AgentStartEvent $change) use (&$changes): void {
            $changes[] = $change::class;
        });

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
            function () use (&$starts): void {
                $starts[] = $this->start();
            },
        );

        $this->assertSame(StartCause::First, $starts[0]->cause);
        $this->assertSame(
            [StartStep::BuildImage, StartStep::MakeContainer],
            $starts[0]->stepsThatAre(StartStepStatus::Done),
        );
        $this->assertSame([StartStep::StartDriver], $starts[0]->stepsThatAre(StartStepStatus::Running));
        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
        $this->assertSame([AgentStartCreated::class, ...array_fill(0, 5, AgentStartMoved::class)], $changes);

        $this->letAgentReply(
            'Which fruit word did you reply with first?',
            $this->driverResuming(...),
            function () use (&$starts): void {
                $starts[] = $this->start();
            },
        );

        $this->assertSame(StartCause::Again, $starts[1]->cause);
    }

    public function test_a_start_waits_for_its_image_and_goes_on_as_soon_as_that_is_built(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$job, 'handle']);

        $this->assertSame([StartStep::BuildImage], $this->start()->stepsThatAre(StartStepStatus::Running));

        $laterTry = Queue::pushed(ReplyToMessage::class)->sole();

        $this->assertFalse($laterTry->isEarly);

        $this->app->call([Queue::pushed(PrepareProviderImage::class)->sole(), 'handle']);

        $earlyTry = Queue::pushed(ReplyToMessage::class)->last();

        $this->assertTrue($earlyTry->isEarly);

        $this->runWith($earlyTry, $this->driverShowing(self::RECORDING, self::QUESTION, ?));

        $this->assertSame(['apple'], $this->replies());

        $this->app->call([$laterTry, 'handle']);

        $this->assertSame(['apple'], $this->replies());
    }

    public function test_a_start_that_waits_for_its_image_is_tried_once_more_and_then_at_its_limit_alone(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$job, 'handle']);
        $this->travel(5)->seconds();

        $soon = Queue::pushed(ReplyToMessage::class)->sole();

        $this->app->call([$soon, 'handle']);

        $atLimit = Queue::pushed(ReplyToMessage::class)->last();

        $this->app->call([$this->sendMessage('And the pear?'), 'handle']);

        $tries = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->attempt > 0);

        $this->assertSame([$soon, $atLimit], $tries->values()->all());

        $this->travel(35)->minutes();
        $this->app->call([$atLimit, 'handle']);

        $this->assertSame(AgentStartStatus::Failed, $this->start()->status);
    }

    public function test_a_start_that_waits_for_something_else_after_its_folder_still_gives_up_at_the_limit(): void
    {
        $job = $this->sendMessage(self::QUESTION);
        $afterFolder = new ReplyToMessage($job->actorId, $job->inboxId, $job->messageId, isEarly: true);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$afterFolder, 'handle']);
        $this->travel(5)->seconds();
        $this->app->call([Queue::pushed(ReplyToMessage::class)->sole(), 'handle']);
        $this->travel(35)->minutes();
        $this->app->call([Queue::pushed(ReplyToMessage::class)->last(), 'handle']);

        $this->assertSame(AgentStartStatus::Failed, $this->start()->status);
    }

    public function test_the_next_message_takes_over_the_try_at_the_limit_of_one_that_is_deleted(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$job, 'handle']);
        $this->travel(5)->seconds();
        $this->app->call([Queue::pushed(ReplyToMessage::class)->sole(), 'handle']);

        $atLimit = Queue::pushed(ReplyToMessage::class)->last();
        $next = $this->sendMessage('And the pear?');

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $job->messageId));
        $this->travel(35)->minutes();
        $this->app->call([$atLimit, 'handle']);

        $takenOver = Queue::pushed(ReplyToMessage::class)->last();

        $this->assertSame($next->messageId, $takenOver->messageId);

        $this->app->call([$takenOver, 'handle']);

        $this->assertSame(AgentStartStatus::Failed, $this->start()->status);
    }

    public function test_a_start_whose_image_cannot_be_built_fails_with_what_was_printed_until_it_is_tried_again(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$job, 'handle']);

        $laterTry = Queue::pushed(ReplyToMessage::class)->sole();
        $error = ImageBuildFailed::of('agent', 'write /usr/lib: no space left on device');

        Queue::pushed(PrepareProviderImage::class)->sole()->failed($error);

        $failure = $this->start()->failure->get();

        $this->assertSame(AgentStartStatus::Failed, $this->start()->status);
        $this->assertSame([StartStep::BuildImage], $this->start()->stepsThatAre(StartStepStatus::Failed));
        $this->assertSame(__('agents.starts.failure.disk_full'), $failure->reason);
        $this->assertSame($error->getMessage(), $failure->output->get());
        $this->assertSame([], $this->replies());

        $this->app->call([$laterTry, 'handle']);

        Queue::assertPushed(ReplyToMessage::class, 1);

        $delivery = TurnDelivery::query()->waiting()->sole();

        $this->dispatch(new ResumeTurnDeliveryCommand($delivery->id, DeliveryVersionData::new($delivery->version)));

        $this->assertSame([StartStep::BuildImage], $this->start()->stepsThatAre(StartStepStatus::Running));
        $this->assertTrue($this->start()->failure->isEmpty());

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_start_ends_once_the_message_it_was_for_is_gone(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->app->call([$job, 'handle']);

        $this->assertSame(AgentStartStatus::Running, $this->start()->status);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $job->messageId));

        $this->app->call([Queue::pushed(ReplyToMessage::class)->sole(), 'handle']);

        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
    }

    public function test_another_agent_reads_why_a_turn_could_not_start_as_the_reply(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));
        $inboxes = $this->domain(InboxesApi::class);
        $sharedId = $this->openInbox('Fruit', [$this->agent, $other])->id;

        Queue::fakeExcept([DeliverMessage::class]);

        $this->asActor($other, static fn () => $inboxes->send($sharedId, 'Which fruit?'));

        $this->app->call([Queue::pushed(ReplyToMessage::class)->last(), 'handle']);

        Queue::pushed(PrepareProviderImage::class)->sole()->failed(ImageBuildFailed::unfinished('agent'));

        $reason = __('agents.starts.failure.build');

        $this->assertSame([$reason], $this->bodiesWrittenBy($sharedId, $this->agent->actorId()));
        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
    }

    public function test_another_agent_reads_once_which_commands_hold_a_restart_until_other_ones_do(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));
        $inboxes = $this->domain(InboxesApi::class);
        $sharedId = $this->openInbox('Fruit', [$this->agent, $other])->id;

        Queue::fakeExcept([DeliverMessage::class]);

        $server = CommandsStillRunning::holding([new HoldingProcessData('server', 'the server', '1')]);
        $build = CommandsStillRunning::holding([new HoldingProcessData('build', 'the build', '1')]);

        $this->asActor($other, static fn () => $inboxes->send($sharedId, 'Which fruit?'));

        $first = Queue::pushed(ReplyToMessage::class)->last();

        $this->refuseStart($first, $server);
        $this->refuseStart($first, $server);

        $this->asActor($other, static fn () => $inboxes->send($sharedId, 'And which colour?'));

        $second = Queue::pushed(ReplyToMessage::class)->last();

        $this->refuseStart($second, $server);

        $this->assertSame([$server->getMessage()], $this->bodiesWrittenBy($sharedId, $this->agent->actorId()));

        $this->refuseStart($first, $build);
        $this->refuseStart($second, $build);

        $this->assertSame(
            [$build->getMessage(), $server->getMessage()],
            $this->bodiesWrittenBy($sharedId, $this->agent->actorId()),
        );
        $this->assertSame(['build'], array_column($this->start()->failure->get()->holding, 'processId'));
        Queue::assertPushed(AnnounceHeldRestart::class, 2);
    }

    public function test_why_a_turn_could_not_start_stands_at_the_start_in_the_chat(): void
    {
        $refusal = AgentRefused::accountUnusable('Ada', 'Main');

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
            static fn (): never => throw $refusal,
        );

        $this->assertSame([], $this->replies());
        $this->assertSame($refusal->getMessage(), $this->start()->failure->get()->reason);
        $this->assertSame([StartStep::StartDriver], $this->start()->stepsThatAre(StartStepStatus::Failed));
    }

    public function test_a_message_to_an_agent_of_a_terminal_nobody_has_waits_and_starts_no_program(): void
    {
        $user = $this->current()->actor();
        $data = CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low');
        $other = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->asActor($user, fn (): string => $this->openInbox('Fruit', $user, $other)->id);
        $message = $this->asActor($user, static fn (): MessageHeader => $inboxes->send($inboxId, self::QUESTION));

        $this->app->call([new ReplyToMessage($other->actorId, $inboxId, $message->id), 'handle']);

        $this->assertTrue($inboxes->messageExists(MessageFilters::inInbox($inboxId)->unreadBy($other)));
        $this->assertDatabaseMissing('driver_runs', ['actor_id' => $other->actorId]);
    }

    public function test_a_turn_that_breaks_on_an_error_says_so_at_the_start_in_the_chat_and_reports_it(): void
    {
        $error = new ValueError('broken');

        Exceptions::fake();

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
            static fn (): never => throw $error,
        );

        Exceptions::assertReported(ValueError::class);

        $this->assertSame(AgentRefused::turnBroken()->getMessage(), $this->start()->failure->get()->reason);
    }

    public function test_an_answer_whose_driver_ends_halfway_stays_and_its_agent_is_to_go_on(): void
    {
        $lines = explode("\n", trim($this->recordingNamed(self::RECORDING)));
        $interrupted = array_slice($lines, 0, -1);

        Exceptions::fake();
        Queue::fake([ResumeCutOffTurn::class]);

        $this->letAgentReply(self::QUESTION, $this->driverPlaying(implode("\n", $interrupted), self::QUESTION, ?));

        Exceptions::assertReported(TurnBrokenOff::class);
        Queue::assertPushed(ResumeCutOffTurn::class, 1);

        $this->assertSame(['apple'], $this->replies());
        $this->assertTrue(DriverRun::query()->sole()->is_to_go_on);
        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
    }

    /**
     * @param  list<ToolType>  $toolsAfterReply
     * @param  list<string>  $replies  what stands in the chat; the recording writes its words before the tool is used
     */
    #[TestWith([[], ['My own answer.']])]
    #[TestWith([[ToolType::Web], ['apple', 'My own answer.']])]
    public function test_the_closing_words_after_an_answer_by_tool_are_kept_only_after_more_work(
        array $toolsAfterReply,
        array $replies,
    ): void {
        $job = $this->sendMessage(self::QUESTION);

        $reply = function () use ($job, $toolsAfterReply): void {
            // The clock of a test stands still, and an answer is written after its turn began.
            $this->travel(1)->seconds();
            $run = DriverRun::query()->sole();
            $requestId = $this->requestTool($run, ToolType::Journal, 'mcp__journal__messages_create');

            $this->asActor($this->agent, function () use ($job, $run, $requestId): void {
                $answered = Some::create($job->messageId);
                $answer = CreateMessageData::new('My own answer.');

                $this->dispatch(new CreateMessageCommand($this->inboxId, $answer, repliesToMessageId: $answered));
                $this->app->make(CurrentRun::class)->enter($run->asResource());
                $this->app->make(RunDeliveries::class)->record($requestId, $run->subject);
            });

            foreach ($toolsAfterReply as $type) {
                $this->requestTool($run, $type, 'WebSearch');
            }
        };

        $this->runWith($job, $this->driverPlaying($this->recordingNamed(self::RECORDING), self::QUESTION, ?), $reply);

        $this->assertSame($replies, $this->replies());
    }

    /**
     * Records that the run asks to use the tool, and gives the id of that call.
     */
    private function requestTool(DriverRun $run, ToolType $type, string $name): string
    {
        $call = new HookCall('PreToolUse', ['tool_name' => $name], $type, toolName: new Some($name));

        return $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()))->id;
    }

    public function test_a_reply_with_a_key_is_replaced_by_a_notice(): void
    {
        $key = 'ghp_'.str_repeat('a', 24);
        $recorded = str_replace('apple', $key, $this->recordingNamed(self::RECORDING));

        $recordedPrompt = str_replace('apple', $key, self::QUESTION);

        $this->letAgentReply(self::QUESTION, $this->driverPlaying($recorded, $recordedPrompt, ?));

        $this->assertSame([__('agents.turns.inbox_turn_runner.reply_with_key')], $this->replies());
    }

    /**
     * Runs the reply while the start of the driver is refused.
     */
    private function refuseStart(ReplyToMessage $job, DomainRefusal $refusal): void
    {
        $recording = $this->driverShowing(self::RECORDING, self::QUESTION, self::QUESTION);
        $launcher = new WorkingLauncher($recording, static fn (): never => throw $refusal);

        $this->app->instance(DriverLauncher::class, $launcher);

        $this->app->call([$job, 'handle']);
    }

    /**
     * The start of the agent for the chat.
     */
    private function start(): AgentStart
    {
        return AgentStart::query()->forActorId($this->agent->actorId())->sole();
    }
}
