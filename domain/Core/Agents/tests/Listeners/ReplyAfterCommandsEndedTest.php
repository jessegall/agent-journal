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
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(ReplyAfterCommandsEnded::class)]
final class ReplyAfterCommandsEndedTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;
    use SeedsInbox;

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

        Queue::fakeExcept([DeliverMessage::class]);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $message = $inboxes->send($inbox->id, 'Run the tests');

        Queue::assertPushed(ReplyToMessage::class, 1);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new()));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $inbox->id,
        );

        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_server_left_running_holds_back_no_turn(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $this->asActor($agent, function () use ($agent): void {
            $this->workInRun($agent, 'x');

            $data = CreateBackgroundProcessData::new('page', 'npm start', ProcessType::Server);

            $this->dispatch(new CreateBackgroundProcessCommand($data));
        });

        Queue::fakeExcept([DeliverMessage::class]);

        $message = $inboxes->send($inbox->id, 'Run the tests');

        $this->app->make(ReplyAfterCommandsEnded::class)->handle($this->endOf($agent));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->messageId === $message->id,
        );
        Queue::assertPushed(ReplyToMessage::class, 2);
    }

    public function test_a_command_that_ran_in_the_foreground_looks_for_no_waiting_message_when_it_ends(): void
    {
        $agent = $this->agentActor();

        $this->openInbox('Talk', [$this->actor(), $agent]);

        $runId = $this->workInRun($agent, 'x')->id;
        $payload = ['tool_use_id' => 'call'];

        $this->recordShellHook($runId, 'PreToolUse', $payload, 'ls');

        $queries = $this->queriesOn(
            'messages',
            fn () => $this->recordShellHook($runId, 'PostToolUse', [...$payload, 'tool_response' => 'notes'], 'ls'),
        );

        $this->assertSame(ProcessStatus::Finished, Process::query()->forActor($agent->actorId())->sole()->status);
        $this->assertSame([], $queries);
    }

    public function test_a_message_waiting_in_an_older_inbox_behind_many_idle_ones_gets_its_reply(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $older = $this->openInbox('Older', [$user, $agent]);

        Queue::fakeExcept([DeliverMessage::class]);

        $message = $inboxes->send($older->id, 'Still there?');

        foreach (range(1, 21) as $number) {
            $this->openInbox("Idle {$number}", [$user, $agent]);
        }

        $this->app->make(ReplyAfterCommandsEnded::class)->handle($this->endOf($agent));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $older->id,
        );
    }

    public function test_another_agents_answer_to_a_user_starts_no_reply_when_commands_end(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $agent = $this->agentActor();
        $fellow = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Agents', [$this->actor(), $fellow]);
        $question = $inboxes->send($inbox->id, 'Is it done?');

        $this->travel(1)->seconds();
        $this->dispatch(new AddInboxMemberCommand($inbox->id, $agent->actorId()));
        $this->asActor($fellow, fn () => $inboxes->send($inbox->id, 'Done', new Some($question->id)));

        $this->app->make(ReplyAfterCommandsEnded::class)->handle($this->endOf($agent));

        Queue::assertNotPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $agent->actorId(),
        );
    }

    /**
     * The end of a command the agent ran in the background.
     */
    private function endOf(Actor $agent): BackgroundProcessEnded
    {
        return new BackgroundProcessEnded(
            'process',
            $agent->actorId(),
            'x',
            'Tests',
            false,
            new Some(0),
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
