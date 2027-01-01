<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\StartForHeldNotices;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\LosesWorkers;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(StartWithNotice::class)]
final class StartWithNoticeTest extends EngineTestCase
{
    use LosesWorkers;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;

    /**
     * The words the recorded driver was given.
     */
    private const string RECORDED_PROMPT = 'Reply with exactly the word: apple';

    public function test_an_agent_that_was_stopped_starts_no_turn_for_it(): void
    {
        [$agent, $inboxId] = $this->agentInChat();

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inboxId,
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        $asked = 0;
        $launcher = $this->createStub(DriverLauncher::class);

        $launcher->method('stepsOf')->willReturnCallback(static function () use (&$asked): array {
            $asked++;

            return [];
        });

        $this->app->instance(DriverLauncher::class, $launcher);

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->app->call([$this->jobFor($agent, $inboxId), 'handle']);

        $this->assertSame(0, $asked);
        $this->assertCount(0, $this->messagesIn($inboxId));
    }

    public function test_an_agent_stopped_while_its_work_goes_on_is_started_for_it(): void
    {
        $this->replayNewsTurn();

        [$agent, $inboxId] = $this->agentInChat();

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inboxId,
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        $this->dispatch(new StopDriverRunCommand($run->id, StoppedWork::Paused));

        $this->app->call([$this->jobFor($agent, $inboxId), 'handle']);

        $this->assertCount(1, $this->messagesIn($inboxId));
    }

    public function test_an_idle_agent_starts_a_turn_for_the_work_held_for_it(): void
    {
        $this->replayNewsTurn();

        [$agent, $inboxId] = $this->agentInChat();

        $this->app->call([$this->jobFor($agent, $inboxId), 'handle']);

        $this->assertCount(1, $this->messagesIn($inboxId));
    }

    public function test_work_whose_worker_was_lost_before_the_prompt_is_started_once_by_the_round(): void
    {
        $this->replayNewsTurn();

        [$agent, $inboxId] = $this->agentInChat();
        $queue = Queue::getFacadeRoot();
        $job = $this->jobFor($agent, $inboxId);

        Queue::swap($queue);

        $line = $this->lineAfterLostWorker($job);

        $this->runLine($line);

        // The job that came back had its one try already.
        $this->assertSame([], $this->messagesIn($inboxId));

        $this->app->call([new StartForHeldNotices(), 'handle']);
        $this->runLine($line);

        // The recorded driver reports no hooks: the agent's next one is what shows it the work.
        $this->toolRequestOf($agent);

        $this->app->call([new StartForHeldNotices(), 'handle']);
        $this->runLine($line);

        $this->assertCount(1, $this->messagesIn($inboxId));
        $this->assertDatabaseCount('driver_runs', 1);
    }

    public function test_the_start_shown_for_news_is_written_once_and_ended_once(): void
    {
        $this->replayNewsTurn();

        [$agent, $inboxId] = $this->agentInChat();
        $writes = [];

        DB::listen(static function (QueryExecuted $query) use (&$writes): void {
            if (preg_match('/^(insert into|update|delete from) "agent_starts"/', $query->sql, $write) === 1) {
                $writes[] = $write[1];
            }
        });

        $job = $this->jobFor($agent, $inboxId);

        $this->assertSame(AgentStartStatus::Running, AgentStart::query()->forActor($agent)->sole()->status);

        $this->app->call([$job, 'handle']);

        $this->assertSame(AgentStartStatus::Finished, AgentStart::query()->forActor($agent)->sole()->status);
        $this->assertSame(['insert into', 'update', 'update'], $writes);
    }

    public function test_work_the_agent_was_shown_in_the_meantime_starts_nothing(): void
    {
        $this->mock(DriverLauncher::class)->shouldIgnoreMissing()->shouldNotReceive('launch');

        [$agent, $inboxId] = $this->agentInChat();
        $job = $this->jobFor($agent, $inboxId);

        $this->toolRequestOf($agent);

        $this->app->call([$job, 'handle']);

        $this->assertSame([], $this->messagesIn($inboxId));
        $this->assertSame(AgentStartStatus::Finished, AgentStart::query()->forActor($agent)->sole()->status);
    }

    public function test_a_notice_is_tried_again_when_its_folder_is_being_prepared(): void
    {
        [$agent, $inboxId] = $this->agentInChat();
        $job = $this->jobFor($agent, $inboxId);

        $this->mock(WorkingFolderReader::class)->shouldReceive('folderOf')->andThrow(DriverImagePreparing::refusal());

        $this->app->call([$job, 'handle']);

        Queue::assertPushedTimes(StartWithNotice::class, 2);
    }

    public function test_a_refused_start_is_logged_and_shown_on_the_agent_and_keeps_the_notice(): void
    {
        [$agent, $inboxId] = $this->agentInChat();
        $job = $this->jobFor($agent, $inboxId);
        $log = Log::spy();

        $this->mock(WorkingFolderReader::class)->shouldReceive('folderOf')->andThrow(AgentRefused::startChanged());

        $this->app->call([$job, 'handle']);

        $log->shouldHaveReceived('warning')->once();

        $this->assertSame(
            AgentRefused::startChanged()->getMessage(),
            AgentStart::query()->forActor($agent)->sole()->failure->get()->reason,
        );

        $this->assertSame(1, AgentStart::query()->forActorId($agent->actorId())
            ->withStatus(AgentStartStatus::Failed)->count());

        $this->assertContains($agent->actorId(), $this->app->make(KnownFrameReader::class)
            ->allHoldersOf(HeldNoticesState::class));
    }

    /**
     * Has the driver replay a recorded turn that answers the news.
     */
    private function replayNewsTurn(): void
    {
        $recording = File::get(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $path = storage_path('framework/testing/start-with-notice.jsonl');

        File::ensureDirectoryExists(dirname($path));

        File::put($path, str_replace(self::RECORDED_PROMPT, __('agents.prompts.news_waiting'), $recording));

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($path));
    }

    /**
     * An agent in a chat with a user, and the id of that chat.
     *
     * @return array{Actor, string}
     */
    private function agentInChat(): array
    {
        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));

        return [$agent, $this->openInbox('Talk', $user, $agent)->id];
    }

    /**
     * Hands the agent work and gives the job that starts it.
     */
    private function jobFor(Actor $agent, string $inboxId): StartWithNotice
    {
        Queue::fake([StartWithNotice::class]);

        $notice = TextNotice::of($agent->actorId(), $inboxId, 'Your work got a remark.');

        $data = HoldAgentNoticeData::new($notice->source(), $notice->text(), $notice->messageInboxId(), $notice->messageVersion());

        $this->dispatch(new StartWithNoticeCommand($notice->actorId(), $data));

        return Queue::pushed(StartWithNotice::class)->sole();
    }
}
