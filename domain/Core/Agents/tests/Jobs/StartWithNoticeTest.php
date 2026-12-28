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
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(StartWithNotice::class)]
final class StartWithNoticeTest extends EngineTestCase
{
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

        $this->mock(DriverLauncher::class)->shouldIgnoreMissing()->shouldNotReceive('stepsOf');
        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->app->call([$this->jobFor($agent, $inboxId), 'handle']);

        $this->assertCount(0, $this->messagesIn($inboxId));
    }

    public function test_an_idle_agent_starts_a_turn_for_the_work_held_for_it(): void
    {
        $recording = File::get(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $path = storage_path('framework/testing/start-with-notice.jsonl');

        File::ensureDirectoryExists(dirname($path));
        File::put($path, str_replace(self::RECORDED_PROMPT, __('agents.prompts.news_waiting'), $recording));

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($path));

        [$agent, $inboxId] = $this->agentInChat();

        $this->app->call([$this->jobFor($agent, $inboxId), 'handle']);

        $this->assertCount(1, $this->messagesIn($inboxId));
    }

    public function test_work_the_agent_was_shown_in_the_meantime_starts_nothing(): void
    {
        $this->mock(DriverLauncher::class)->shouldIgnoreMissing()->shouldNotReceive('launch');

        [$agent, $inboxId] = $this->agentInChat();
        $job = $this->jobFor($agent, $inboxId);

        $this->toolRequestOf($agent);
        $this->app->call([$job, 'handle']);

        $this->assertSame([], $this->messagesIn($inboxId));
    }

    public function test_a_notice_is_tried_again_when_its_folder_is_being_prepared(): void
    {
        [$agent, $inboxId] = $this->agentInChat();
        $job = $this->jobFor($agent, $inboxId);

        $this->mock(WorkingFolderReader::class)->shouldReceive('folderOf')->andThrow(DriverImagePreparing::refusal());

        $this->app->call([$job, 'handle']);

        Queue::assertPushedTimes(StartWithNotice::class, 2);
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

        $this->domain(AgentsApi::class)->startWith($notice);

        return Queue::pushed(StartWithNotice::class)->sole();
    }
}
