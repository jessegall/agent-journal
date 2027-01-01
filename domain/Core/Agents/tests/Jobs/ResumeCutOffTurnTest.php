<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Jobs\ResumeCutOffTurns;
use Domain\Core\Agents\Tests\Support\LosesWorkers;
use Domain\Core\Agents\Tests\Support\PlaysRecordedReplies;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(ResumeCutOffTurn::class)]
final class ResumeCutOffTurnTest extends EngineTestCase
{
    use LosesWorkers;
    use PlaysRecordedReplies;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));
        $this->inboxId = $this->openInbox('Talk', [$user, $this->agent])->id;
    }

    public function test_the_agent_goes_on_once_with_the_line_that_its_turn_was_cut_off(): void
    {
        $run = $this->runCutOff();

        $this->answerTo(__('agents.prompts.cut_off'));

        $this->resume($run);
        $this->resume($run);

        $this->assertSame(['apple'], $this->replies());
        $this->assertFalse($run->refresh()->is_to_go_on);
        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_a_cut_off_turn_whose_worker_was_lost_goes_on_once_by_the_round(): void
    {
        $run = $this->runCutOff();

        $this->answerTo(__('agents.prompts.cut_off'));

        $line = $this->lineAfterLostWorker(new ResumeCutOffTurn($run->id));

        $this->runLine($line);

        // The job that came back had its one try already.
        $this->assertSame([], $this->replies());

        $this->app->call([new ResumeCutOffTurns(), 'handle']);
        $this->runLine($line);
        $this->app->call([new ResumeCutOffTurns(), 'handle']);
        $this->runLine($line);

        $this->assertSame(['apple'], $this->replies());
        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_a_message_that_came_in_meanwhile_comes_in_the_same_turn(): void
    {
        $run = $this->runCutOff();

        Queue::fake([ReplyToMessage::class]);

        $this->domain(InboxesApi::class)->send($this->inboxId, self::QUESTION);

        $messageId = $this->messagesIn($this->inboxId)[0]->id;
        $shown = self::presented($this->inboxId, $messageId, self::QUESTION);

        $this->answerTo(__('agents.prompts.cut_off')."\n\n{$shown}");

        $this->resume($run);

        $this->app->call([
            new ReplyToMessage($this->agent->actorId(), $this->inboxId, $messageId),
            'handle',
        ]);

        $waiting = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);

        $this->assertSame(['apple'], $this->replies());
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMessages($waiting));
        $this->assertDatabaseCount('driver_runs', 2);
    }

    public function test_the_answer_of_a_resumed_turn_keeps_no_list_of_the_messages_it_answers(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->domain(InboxesApi::class)->send($this->inboxId, 'What do we pay Ben?');
        $first = $this->idOf('What do we pay Ben?');

        $this->asActor($this->agent, fn () => $this->dispatch(
            new ReadShownMessagesCommand([$this->inboxId], [$first => 1]),
        ));

        $run = $this->runCutOff();

        $this->domain(InboxesApi::class)->send($this->inboxId, self::QUESTION);

        $shown = self::presented($this->inboxId, $this->idOf(self::QUESTION), self::QUESTION);

        $this->answerTo(__('agents.prompts.cut_off')."\n\n{$shown}");
        $this->resume($run);

        $reply = $this->messageSaying('apple');

        $this->assertSame(['apple'], $this->replies());
        $this->assertSame($this->agent->actorId(), $reply->actorId);
        $this->assertSame([], $reply->turnIds);
    }

    public function test_an_agent_whose_commands_still_run_goes_on_later(): void
    {
        $run = $this->runCutOff();

        $this->refuseStartsWith(CommandsStillRunning::holding([new HoldingProcessData('server', 'the server', '1')]));

        $this->resume($run);

        $this->assertSame([], $this->replies());
        $this->assertTrue($run->refresh()->is_to_go_on);
    }

    public function test_an_agent_that_cannot_start_says_why_and_waits(): void
    {
        $run = $this->runCutOff();
        $refusal = DriverStartRefused::imageUnavailable();

        $this->refuseStartsWith($refusal);

        $this->resume($run);
        $this->resume($run);

        $this->assertSame([$refusal->getMessage()], $this->replies());
        $this->assertFalse($run->refresh()->is_to_go_on);
    }

    /**
     * The id of the message of the chat with these words.
     */
    private function idOf(string $body): string
    {
        return $this->messageSaying($body)->id;
    }

    /**
     * The message of the chat with these words.
     */
    private function messageSaying(string $body): MessageContract
    {
        return array_find(
            $this->messagesIn($this->inboxId),
            static fn (MessageContract $message): bool => $message->body === $body,
        );
    }

    /**
     * A turn of the agent in the chat that was cut off.
     */
    private function runCutOff(): DriverRun
    {
        $run = $this->workInRun($this->agent, $this->inboxId);

        $this->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));

        $this->travel(1)->seconds();

        return $run;
    }

    /**
     * Has the recorded driver answer this prompt.
     */
    private function answerTo(string $prompt): void
    {
        $this->instance(DriverLauncher::class, $this->driverShowing(self::RECORDING, self::QUESTION, $prompt));
    }

    /**
     * Has every start of a driver be refused.
     */
    private function refuseStartsWith(Throwable $refusal): void
    {
        $this->mock(DriverLauncher::class)->shouldIgnoreMissing()->shouldReceive('stepsOf')->andThrow($refusal);
    }

    /**
     * Runs the job that goes on with the run.
     */
    private function resume(DriverRun $run): void
    {
        $this->app->call([new ResumeCutOffTurn($run->id), 'handle']);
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
