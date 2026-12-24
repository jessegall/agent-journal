<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[Tests(ReplyToNotice::class)]
final class ReplyToNoticeTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;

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

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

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
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->mock(DriverLauncher::class)
            ->shouldIgnoreMissing()
            ->shouldReceive('stepsOf')
            ->andThrow(CommandsStillRunning::named(['the server']));

        $this->app->call([new ReplyToNotice($agent->actorId(), $inbox->id, self::NOTICE), 'handle']);

        $this->assertSame([], $this->messagesIn($inbox->id));

        $held = ActorFrame::query()->where('actor_id', $agent->actorId())->get()
            ->first(static fn (ActorFrame $frame): bool => $frame->type === 'agents.held_notices');

        $this->assertContains(self::NOTICE, array_column($held->data['heldNotices'], 'text'));
    }

    public function test_a_notice_waits_for_the_next_message_of_an_agent_whose_turn_was_stopped(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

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

    public function test_an_agent_deleted_while_its_driver_starts_never_gets_the_notice(): void
    {
        $recording = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');

        $this->app->instance(DriverLauncher::class, RecordedDriver::fromFile($recording));

        $user = $this->actor();
        $agent = $this->claudeAgent();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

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

    /**
     * The agent the recorded driver was started for.
     */
    private function claudeAgent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}
