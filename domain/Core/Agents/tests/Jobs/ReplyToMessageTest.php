<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\AgentContainer;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Live\RecordsChanged;
use Closure;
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
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Drivers\ContainerRecordedLauncher;
use Tests\Engine\Fixtures\FirstImageSource;
use Tests\Engine\Fixtures\ImageSourcesDomain;
use Tests\Support\Attributes\Tests;
use Tests\Support\RecordedDriver;
use ValueError;

#[Tests(ReplyToMessage::class)]
final class ReplyToMessageTest extends AgentContainerTestCase
{
    use PlaysRecordedReplies;
    use ResolvesMessages;

    private Actor $user;

    private AgentResource $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        FirstImageSource::$offer = null;
        FirstImageSource::$keepsPins = false;

        $this->user = $this->actor();

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));

        $this->inboxId = $this->domain(InboxesApi::class)
            ->create(label: 'Talk', members: [$this->user, $this->agent])
            ->id;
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
        $this->letAgentReply(self::QUESTION, $this->driverShowing(self::RECORDING, self::QUESTION, ?));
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

    public function test_a_chat_goes_from_its_message_to_the_reply_through_a_stop_and_a_restart_of_the_machine(): void
    {
        Event::fake([RecordsChanged::class]);

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
        );

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        Event::assertDispatched(
            RecordsChanged::class,
            fn (
                RecordsChanged $change,
            ): bool => in_array($this->user->actorId(), $change->userIds, true) && $change->group === 'MessageEvent',
        );

        $this->letAgentReply(
            'Which fruit word did you reply with first?',
            $this->driverResuming(...),
            fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->notEnded()->sole()->id)),
        );

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(1, $this->docker->startedContainers);

        $haystack = array_merge(...array_map(
            static fn (array $exec): array => $exec['start']->command,
            $this->docker->execs,
        ));

        $this->assertContains('/usr/local/bin/journal-process-stop', $haystack);

        $this->docker->endContainer(new AgentContainer($this->agent->actorId())->name());

        $this->letAgentReply('Reply with that one word only.', $this->driverResuming(...));

        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertSame(['container-1'], $this->docker->removedContainers);
        $this->assertCount(2, $this->replies());
        $this->assertFalse(DriverRun::query()->notEnded()->exists());
    }

    public function test_what_an_agent_says_about_the_answer_of_another_agent_goes_to_its_user(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $sharedId = $inboxes->create(label: 'Fruit', members: [$this->agent, $other])->id;
        $queue = Queue::getFacadeRoot();

        Queue::fake();

        $question = $this->asActor($this->agent, static fn () => $inboxes->send($sharedId, 'Which fruit?'));
        $questionId = new Some($question->id);
        $reply = $this->asActor($other, static fn () => $inboxes->send($sharedId, 'An apple.', $questionId));
        $job = Queue::pushed(ReplyToMessage::class)->last();

        Queue::swap($queue);

        $text = $this->app->make(MessageTextWriter::class)->textsOf($sharedId, [$reply->id], $this->agent)->text;
        $prompt = __('core.prompts.no_commands')."\n\n{$text}";
        $recording = $this->driverShowing(self::RECORDING, self::QUESTION, $prompt);

        $this->app->instance(DriverLauncher::class, new ContainerRecordedLauncher(
            $this->app->make(DockerDriverLauncher::class),
            $recording,
            static function (): void {},
        ));

        $this->app->call([$job, 'handle']);

        $this->assertSame(['apple'], $this->replies());
        $this->assertSame(['Which fruit?'], $this->bodiesWrittenBy($sharedId, $this->agent->actorId()));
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

        Queue::fake();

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

    public function test_a_start_whose_image_cannot_be_built_fails_with_what_was_printed_until_it_is_tried_again(): void
    {
        $job = $this->sendMessage(self::QUESTION);

        Queue::fake();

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

        Queue::fake();

        $this->app->call([$job, 'handle']);

        $this->assertSame(AgentStartStatus::Running, $this->start()->status);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $job->messageId));

        $this->app->call([Queue::pushed(ReplyToMessage::class)->sole(), 'handle']);

        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
    }

    public function test_another_agent_reads_why_a_turn_could_not_start_as_the_reply(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inboxes = $this->domain(InboxesApi::class);
        $sharedId = $inboxes->create(label: 'Fruit', members: [$this->agent, $other])->id;

        Queue::fake();

        $this->asActor($other, static fn () => $inboxes->send($sharedId, 'Which fruit?'));

        $this->app->call([Queue::pushed(ReplyToMessage::class)->last(), 'handle']);

        Queue::pushed(PrepareProviderImage::class)->sole()->failed(ImageBuildFailed::unfinished('agent'));

        $reason = __('agents.starts.failure.build');

        $this->assertSame([$reason], $this->bodiesWrittenBy($sharedId, $this->agent->actorId()));
        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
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

        $this->letAgentReply(self::QUESTION, $this->driverPlaying(implode("\n", $interrupted), self::QUESTION, ?));

        Exceptions::assertReported(TurnBrokenOff::class);

        $this->assertSame(['apple'], $this->replies());
        $this->assertTrue(DriverRun::query()->sole()->is_to_go_on);
        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
    }

    public function test_an_agent_that_answered_with_the_message_tool_gets_no_second_answer_from_its_closing_words(): void
    {
        $job = $this->sendMessage(self::QUESTION);
        $reply = fn (): mixed => $this->asActor($this->agent, fn (): mixed => $this->dispatch(new CreateMessageCommand(
            $this->inboxId,
            CreateMessageData::new('My own answer.'),
            Some::create($job->messageId),
        )));

        $this->runWith($job, $this->driverPlaying($this->recordingNamed(self::RECORDING), self::QUESTION, ?), $reply);

        $this->assertSame(['My own answer.'], $this->replies());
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
     * Sends the message from the chat's page and runs the turn that follows from it.
     *
     * @param  string  $body
     * @param  Closure(string): RecordedDriver  $recordingOf  the driver's recording for the prompt it is shown
     * @param  Closure(): mixed  $work  what happens while the driver starts
     * @return void
     */
    private function letAgentReply(
        string $body,
        Closure $recordingOf,
        Closure $work = static function (): void {},
    ): void
    {
        $this->runWith($this->sendMessage($body), $recordingOf, $work);
    }

    /**
     * The start of the agent for the chat.
     */
    private function start(): AgentStart
    {
        return AgentStart::query()->sole();
    }

    /**
     * Sends the message from the chat's page, and gives the reply it queued.
     */
    private function sendMessage(string $body): ReplyToMessage
    {
        $this->travel(1)->seconds();

        $queue = Queue::getFacadeRoot();

        Queue::fake();

        $this->post("/chats/{$this->inboxId}/messages", ['body' => $body])->assertSessionHasNoErrors();

        Queue::assertPushed(ReplyToMessage::class, 1);

        $job = Queue::pushed(ReplyToMessage::class)->sole();

        Queue::swap($queue);

        return $job;
    }

    /**
     * Runs the reply with a driver that answers the messages that wait now.
     *
     * @param  ReplyToMessage  $job
     * @param  Closure(string): RecordedDriver  $recordingOf  the driver's recording for the prompt it is shown
     * @param  Closure(): mixed  $work  what happens while the driver starts
     * @return void
     */
    private function runWith(
        ReplyToMessage $job,
        Closure $recordingOf,
        Closure $work = static function (): void {},
    ): void {
        $filters = MessageFilters::inInbox($this->inboxId)->waitingFor($this->agent);
        $prompts = [__('core.prompts.no_commands')];

        foreach ($this->domain(InboxesApi::class)->findMessages($filters) as $message) {
            $prompts[] = self::presented($this->inboxId, $message->id, $message->body);
        }

        $recording = $recordingOf(implode("\n\n", $prompts));
        $launcher = new ContainerRecordedLauncher($this->app->make(DockerDriverLauncher::class), $recording, $work);

        $this->app->instance(DriverLauncher::class, $launcher);

        $this->app->call([$job, 'handle']);
    }

    /**
     * What the agent wrote in the chat.
     *
     * @return list<string>
     */
    private function replies(): array
    {
        return $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId());
    }
}
