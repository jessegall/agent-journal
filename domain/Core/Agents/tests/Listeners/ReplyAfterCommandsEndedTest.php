<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;

#[ListenerTest(ReplyAfterCommandsEnded::class)]
final class ReplyAfterCommandsEndedTest extends EngineTestCase
{
    public function test_the_held_back_turn_starts_once_the_agents_last_command_ended(): void
    {
        $user = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());

        $launcher->shouldReceive('start')->andReturnTrue();

        $data = CreateBackgroundProcessData::from(['name' => 'server', 'command' => 'npm start']);

        $process = $this->asActor($agent, function () use ($agent, $data) {
            $this->workInRun($agent, 'x');

            return $this->dispatch(new CreateBackgroundProcessCommand($data));
        });

        Queue::fake();

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        Queue::assertPushed(ReplyToMessage::class, 1);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::from([])));

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $inbox->id);
        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_message_waiting_in_an_older_inbox_behind_many_idle_ones_gets_its_reply(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $older = $inboxes->create(CreateInboxData::from(['label' => 'Older']), [$user, $agent]);

        Queue::fake();

        $message = $inboxes->createMessage($older->id, CreateMessageData::from(['body' => 'Still there?']));

        foreach (range(1, 21) as $number) {
            $inboxes->create(CreateInboxData::from(['label' => "Idle {$number}"]), [$user, $agent]);
        }

        $this->app->make(ReplyAfterCommandsEnded::class)->handle(new ProcessFinished('process', $agent->getKey()));

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $older->id);
    }

    public function test_a_message_another_agent_wrote_starts_no_reply_when_commands_end(): void
    {
        $agent = $this->agentActor();
        $fellow = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Agents']), [$agent, $fellow]);

        Queue::fake();

        $this->asActor($fellow, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Done'])));

        $this->app->make(ReplyAfterCommandsEnded::class)->handle(new ProcessFinished('process', $agent->getKey()));

        Queue::assertNotPushed(ReplyToMessage::class);
    }

    /**
     * An actor with an agent on it.
     */
    private function agentActor(): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        return $agent;
    }
}
