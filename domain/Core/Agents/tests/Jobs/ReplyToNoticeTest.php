<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\AbandonedTurnCleaner;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\ReadsProcessEnds;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(ReplyToNotice::class)]
final class ReplyToNoticeTest extends EngineTestCase
{
    use ReadsProcessEnds;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The words the recorded driver was given.
     */
    private const string NOTICE = 'Reply with exactly the word: apple';

    public function test_the_agents_turn_on_the_notice_ends_with_a_new_message_in_the_inbox(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $user = $this->actor();

        $agent = $this->claudeAgent();

        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $messages = $this->messagesIn($inbox->id);

        $this->assertCount(1, $messages);
        $this->assertSame($agent->actorId(), $messages[0]->actorId);
        $this->assertSame('apple', $messages[0]->body);
        $this->assertTrue($messages[0]->repliesToMessageId->isEmpty());
    }

    public function test_a_notice_waits_quietly_while_commands_keep_the_agent_from_starting(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $this->mock(DriverLauncher::class)
            ->shouldIgnoreMissing()
            ->shouldReceive('stepsOf')
            ->andThrow(CommandsStillRunning::holding([new HoldingProcessData('server', 'the server', '1')]));

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $this->assertSame([], $this->messagesIn($inbox->id));

        $held = ActorFrame::query()->where('actor_id', $agent->actorId())->get()
            ->first(static fn (ActorFrame $frame): bool => $frame->type === 'agents.held_notices');

        $this->assertContains(self::NOTICE, array_column($held->data['heldNotices'], 'text'));
    }

    public function test_a_notice_waits_for_a_folder_that_is_not_ready_and_writes_nothing_in_the_chat(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $this->mock(WorkingFolderReader::class)->shouldReceive('folderOf')->andThrow(DriverImagePreparing::refusal());

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $start = AgentStart::query()->forActorId($agent->actorId())->sole();

        $this->assertSame([], $this->messagesIn($inbox->id));
        $this->assertSame(AgentStartStatus::Running, $start->status);
        $this->assertTrue($start->isWaiting());

        Queue::assertPushedTimes(StartWithNotice::class, 1);
    }

    public function test_a_notice_waits_for_the_next_message_of_an_agent_whose_turn_was_stopped(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->mock(DriverLauncher::class)->shouldIgnoreMissing()->shouldNotReceive('stepsOf');

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $held = ActorFrame::query()->where('actor_id', $agent->actorId())->get()
            ->first(static fn (ActorFrame $frame): bool => $frame->type === 'agents.held_notices');

        $this->assertSame([], $this->messagesIn($inbox->id));
        $this->assertContains(self::NOTICE, array_column($held->data['heldNotices'], 'text'));
    }

    public function test_a_notice_of_a_stopped_agent_leaves_the_message_waiting_for_its_folder(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        $waiting = StartObservation::running([StartStep::WaitForFolder], holderName: new Some('Grace'));

        $this->journal->dispatched([
            new StopDriverRunCommand($run->id),
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Are you there?'),
            new RecordAgentStartCommand($agent->actorId(), $inbox->id, $waiting),
            fn () => $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']),
        ], function () use ($agent): void {
            $start = AgentStart::query()->forActorId($agent->actorId())->sole();

            $this->assertSame([StartStep::WaitForFolder], $start->stepsThatAre(StartStepStatus::Running));
        });
    }

    public function test_an_agent_deleted_while_its_driver_starts_never_gets_the_notice(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        Event::listen(DriverRunStarted::class, function () use ($agent): void {
            $agentId = Agent::query()->forActorId($agent->actorId())->firstOrFail()->id;

            $this->dispatch(new DeleteAgentCommand($agentId, DeleteAgentData::new(true)));
        });

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);
        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $this->assertSame([], $this->messagesIn($inbox->id));
        $this->assertDatabaseCount('driver_runs', 1);
        $this->assertDatabaseMissing('driver_runs', ['is_ended' => false]);
    }

    #[TestWith(['claude', true])]
    #[TestWith(['claude', false])]
    #[TestWith(['codex', true])]
    #[TestWith(['codex', false])]
    public function test_an_end_the_agent_read_starts_no_turn(string $provider, bool $isReadFirst): void
    {
        [$agent, , $processId] = $this->agentWithEndedProcess($provider);

        if ($isReadFirst) {
            $this->readProcess($agent, $processId);
            $this->deliverNotices();
        } else {
            $this->deliverNotices();
            $this->readProcess($agent, $processId);
        }

        $this->assertSame(0, $this->startsOfWaitingTurns());
    }

    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_an_end_shown_with_the_next_tool_starts_no_turn(string $provider): void
    {
        [$agent] = $this->agentWithEndedProcess($provider);

        $this->deliverNotices();

        $this->assertStringContainsString('the tests', $this->nextToolOf($agent)->context->getOrElse(''));
        $this->assertSame(0, $this->startsOfWaitingTurns());
    }

    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_an_end_the_agent_never_read_starts_a_turn_also_when_another_one_was_read(string $provider): void
    {
        [$agent, $inboxId, $processId] = $this->agentWithEndedProcess($provider);

        $run = $this->workInRun($agent, $inboxId)->asResource();

        $this->endedProcessIn($run, $agent);
        $this->deliverNotices();
        $this->readProcess($agent, $processId);

        $this->assertSame(1, $this->startsOfWaitingTurns());
    }

    public function test_an_end_read_by_another_actor_still_starts_a_turn(): void
    {
        [, , $processId] = $this->agentWithEndedProcess('claude');

        $this->deliverNotices();
        $this->readProcess($this->actor(), $processId);

        $this->assertSame(1, $this->startsOfWaitingTurns());
    }

    public function test_an_end_whose_worker_was_lost_before_the_prompt_starts_its_turn_when_the_job_comes_back(): void
    {
        [$turn, $inboxId] = $this->turnLostBeforeItsPrompt();

        $this->app->call([$turn, 'handle']);

        $this->assertCount(1, $this->messagesIn($inboxId));
    }

    public function test_an_end_whose_worker_was_lost_before_the_prompt_comes_with_the_prompt_to_go_on(): void
    {
        [$turn] = $this->turnLostBeforeItsPrompt();

        $this->endLostTurnOf($turn->actorId);

        $this->assertSame(
            self::NOTICE,
            $this->promptOf($turn->actorId, __('agents.prompts.cut_off'))->context->getOrElse(''),
        );
    }

    public function test_a_turn_whose_worker_was_lost_after_the_prompt_goes_on_without_a_second_one(): void
    {
        [$turn, $inboxId] = $this->turnLostBeforeItsPrompt();

        $context = $this->promptOf($turn->actorId, self::NOTICE)->context->getOrElse('');

        $this->assertStringNotContainsString(self::NOTICE, $context);
        $this->assertFalse(ActorFrame::query()->where('type', 'agents.held_notices')->exists());

        $this->app->call([$turn, 'handle']);

        $this->assertSame([], $this->messagesIn($inboxId));

        $this->endLostTurnOf($turn->actorId);
    }

    public function test_a_notice_that_stood_in_line_before_an_update_still_starts_a_turn(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $agent = $this->claudeAgent();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $job = new ReflectionClass(ReplyToNotice::class)->newInstanceWithoutConstructor();

        $job->__unserialize([
            'actorId' => $agent->actorId(),
            'inboxId' => $inbox->id,
            'notice' => self::NOTICE,
            'writerIds' => [],
        ]);

        $this->app->call([$job, 'handle']);

        $this->assertCount(1, $this->messagesIn($inbox->id));
    }

    /**
     * A turn on the end of a process whose worker was lost once its run was open, and the chat of its agent.
     *
     * @return array{ReplyToNotice, string}
     */
    private function turnLostBeforeItsPrompt(): array
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $agent = $this->claudeAgent();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);

        $this->nextToolOf($agent);

        Queue::fake([ReplyToNotice::class]);

        $notice = new DeliverNotice($agent->actorId(), $inbox->id, self::NOTICE, source: new Some('process-end:1'));

        $this->app->call([$notice, 'handle']);

        $turn = Queue::pushed(ReplyToNotice::class)->sole();
        $isLost = true;

        Event::listen(DriverRunStarted::class, static function () use (&$isLost): void {
            if ($isLost) {
                $isLost = false;

                throw new RuntimeException('The worker is gone.');
            }
        });

        try {
            $this->app->call([$turn, 'handle']);
        } catch (RuntimeException) {
            return [$turn, $inbox->id];
        }

        $this->fail('The turn went on without its worker.');
    }

    /**
     * Has the clean-up of each minute end the turn of the agent whose worker is gone, which the agent then goes on with.
     */
    private function endLostTurnOf(string $actorId): void
    {
        $this->travel(1)->minutes();

        $this->app->make(AbandonedTurnCleaner::class)();

        $this->assertTrue(DriverRun::query()->forActors([$actorId])->sole()->is_to_go_on);
    }

    /**
     * The answer to the prompt as the driver of the agent hands it over.
     */
    private function promptOf(string $actorId, string $prompt): HookResponse
    {
        $call = new HookCall('UserPromptSubmit', ['prompt' => $prompt], ToolType::Other);

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * An agent of the provider in a container with a process that ended, its chat and the id of the process.
     *
     * @return array{AgentResource, string, string}
     */
    private function agentWithEndedProcess(string $provider): array
    {
        Queue::fake([DeliverNotice::class, ReplyToNotice::class]);

        $user = $this->actor();
        $agent = $provider === 'claude' ? $this->claudeAgent() : $this->agentOn($this->codexAccount('Agent'));
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $run = $this->workInRun($agent, $inbox->id)->asResource();
        $processId = $this->endedProcessIn($run, $agent);

        return [$agent, $inbox->id, $processId];
    }

    /**
     * How many of the turns that stand in line start the program of their agent.
     */
    private function startsOfWaitingTurns(): int
    {
        $starts = 0;

        $this->mock(WorkingFolderReader::class)->shouldReceive('folderOf')
            ->andReturnUsing(static function () use (&$starts): never {
                $starts++;

                throw CommandsStillRunning::holding([new HoldingProcessData('server', 'the server', '1')]);
            });

        foreach (Queue::pushed(ReplyToNotice::class) as $turn) {
            $this->app->call([$turn, 'handle']);
        }

        return $starts;
    }

    /**
     * The agent the recorded driver was started for.
     */
    private function claudeAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->sharedAccountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}
