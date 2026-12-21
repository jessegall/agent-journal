<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[Tests(StartWithNotice::class)]
final class StartWithNoticeTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsAssignments;

    /**
     * The words the recorded driver was given.
     */
    private const string RECORDED_PROMPT = 'Reply with exactly the word: apple';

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

    /**
     * An agent in a chat with a user, and the id of that chat.
     *
     * @return array{Actor, string}
     */
    private function agentInChat(): array
    {
        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));

        return [$agent, $this->domain(InboxesApi::class)->create('Talk', $user, $agent)->id];
    }

    /**
     * Hands the agent work and gives the job that starts it.
     */
    private function jobFor(Actor $agent, string $inboxId): StartWithNotice
    {
        Queue::fake([StartWithNotice::class]);

        $this->domain(AgentsApi::class)->startWith(TextNotice::of($agent->actorId(), $inboxId, 'Your work got a remark.'));

        return Queue::pushed(StartWithNotice::class)->sole();
    }
}
