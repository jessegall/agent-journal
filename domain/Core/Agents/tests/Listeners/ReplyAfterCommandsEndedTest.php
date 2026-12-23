<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ProcessFinished;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReplyAfterCommandsEnded::class)]
final class ReplyAfterCommandsEndedTest extends EngineTestCase
{
    public function test_the_held_back_turn_starts_once_the_agents_last_command_ended(): void
    {
        $user = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());

        $launcher->shouldReceive('start')->andReturnTrue();

        $data = CreateBackgroundProcessData::new('server', 'npm start');

        $process = $this->asActor($agent, function () use ($agent, $data) {
            $this->workInRun($agent, 'x');

            return $this->dispatch(new CreateBackgroundProcessCommand($data));
        });

        Queue::fake();

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        Queue::assertPushed(ReplyToMessage::class, 1);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new()));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $inbox->id,
        );

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_message_waiting_in_an_older_inbox_behind_many_idle_ones_gets_its_reply(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $older = $inboxes->create(label: 'Older', members: [$user, $agent]);

        Queue::fake();

        $message = $inboxes->send($older->id, 'Still there?');

        foreach (range(1, 21) as $number) {
            $inboxes->create(label: "Idle {$number}", members: [$user, $agent]);
        }

        $this->app->make(ReplyAfterCommandsEnded::class)->handle(new ProcessFinished('process', $agent->actorId()));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $older->id,
        );
    }

    public function test_another_agents_answer_to_a_user_starts_no_reply_when_commands_end(): void
    {
        Queue::fake();

        $agent = $this->agentActor();
        $fellow = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Agents', members: [$this->actor(), $fellow]);
        $question = $inboxes->send($inbox->id, 'Is it done?');

        $this->travel(1)->seconds();
        $this->dispatch(new AddInboxMemberCommand($inbox->id, $agent->actorId()));
        $this->asActor($fellow, fn () => $inboxes->send($inbox->id, 'Done', new Some($question->id)));

        $this->app->make(ReplyAfterCommandsEnded::class)->handle(new ProcessFinished('process', $agent->actorId()));

        Queue::assertNotPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $agent->actorId(),
        );
    }

    /**
     * An actor with an agent on it.
     */
    private function agentActor(): Actor
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        return $agent;
    }
}
