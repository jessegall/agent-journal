<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\Tests;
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

#[Tests(ReplyAfterCommandsEnded::class)]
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

        $launcher->shouldReceive('canStartFor')->andReturnTrue();

        $launcher->shouldReceive('start')->andReturnTrue();

        $processData = CreateBackgroundProcessData::from(['name' => 'server', 'command' => 'npm start']);

        $process = $this->asActor($agent, function () use ($agent, $processData) {
            $this->workInRun($agent, 'box:x');

            return $this->dispatch(new CreateBackgroundProcessCommand($processData));
        });

        Queue::fake();

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        Queue::assertPushed(ReplyToMessage::class, 1);

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::from(['output' => ''])));

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $job): bool => $job->messageId === $message->id && $job->inboxId === $inbox->id);
        Queue::assertPushed(ReplyToMessage::class, 2);
    }
}
