<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\AgentContainer;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Live\RecordsChanged;
use Closure;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Drivers\ContainerRecordedLauncher;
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

        $this->user = $this->actor();

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));

        $this->inboxId = $this->domain(InboxesApi::class)
            ->create(label: 'Talk', members: [$this->user, $this->agent])
            ->id;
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
            ): bool => $change->userId === $this->user->actorId() && $change->group === 'MessageEvent',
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
        $answer = $this->asActor($other, static fn () => $inboxes->send($sharedId, 'An apple.', $question->id));
        $job = Queue::pushed(ReplyToMessage::class)->last();

        Queue::swap($queue);

        $text = $this->app->make(MessageTextWriter::class)->textsOf($sharedId, [$answer->id], $this->agent)->text;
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

    public function test_why_a_turn_could_not_start_stands_in_the_chat(): void
    {
        $refusal = AgentRefused::accountUnusable('Ada', 'Main');

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
            static fn (): never => throw $refusal,
        );

        $this->assertSame([$refusal->getMessage()], $this->replies());
    }

    public function test_a_turn_that_breaks_on_an_error_says_so_in_the_chat_and_reports_it(): void
    {
        $error = new ValueError('broken');

        Exceptions::fake();

        $this->letAgentReply(
            self::QUESTION,
            $this->driverShowing(self::RECORDING, self::QUESTION, ?),
            static fn (): never => throw $error,
        );

        Exceptions::assertReported(ValueError::class);

        $this->assertSame([AgentRefused::turnBroken()->getMessage()], $this->replies());
    }

    public function test_an_answer_whose_driver_ends_halfway_stays_and_the_chat_says_so(): void
    {
        $lines = explode("\n", trim($this->recordingNamed(self::RECORDING)));
        $unended = array_slice($lines, 0, -1);

        Exceptions::fake();

        $this->letAgentReply(self::QUESTION, $this->driverPlaying(implode("\n", $unended), self::QUESTION, ?));

        Exceptions::assertReported(TurnBrokenOff::class);

        $this->assertSame([AgentRefused::turnBroken()->getMessage(), 'apple'], $this->replies());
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
        $this->travel(1)->seconds();

        $queue = Queue::getFacadeRoot();

        Queue::fake();

        $this->post("/chats/{$this->inboxId}/messages", ['body' => $body])->assertSessionHasNoErrors();

        Queue::assertPushed(ReplyToMessage::class, 1);

        $job = Queue::pushed(ReplyToMessage::class)->sole();

        Queue::swap($queue);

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
