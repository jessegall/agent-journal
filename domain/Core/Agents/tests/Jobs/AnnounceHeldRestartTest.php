<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Events\RestartStillHeld;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\AnnounceHeldRestart;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnnounceHeldRestart::class)]
final class AnnounceHeldRestartTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_agent_above_hears_of_a_restart_only_while_a_process_still_holds_it(): void
    {
        Queue::fake();

        $parent = $this->agentNamed('Grace');
        $child = $this->agentNamed('Ada');
        $inbox = $this->openInbox('Work', [$parent, $child]);
        $data = AssignmentReceiptData::new(InboxSubject::of($inbox->id), hash('sha256', '1'), hash('sha256', '1'));
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Build the page.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $process = $this->asActor($child, function () use ($child) {
            $this->workInRun($child, 'x');

            return $this->dispatch(new CreateBackgroundProcessCommand(
                CreateBackgroundProcessData::new('bundle', 'npm run build'),
            ));
        });

        $holding = new HoldingProcessData($process->id, 'bundle', '1');
        $failure = StartFailureData::from(['reason' => 'Waiting for bundle', 'holding' => [$holding]]);
        $observation = StartObservation::failed($failure, [StartStep::StartDriver]);

        $this->dispatch(new RecordAgentStartCommand($child->actorId(), $inbox->id, $observation));

        Event::fake([RestartStillHeld::class]);

        $job = new AnnounceHeldRestart($child->actorId(), $inbox->id);

        $this->app->call([$job, 'handle']);

        Event::assertDispatched(
            RestartStillHeld::class,
            static fn (RestartStillHeld $event): bool => $event->parentActorId === $parent->actorId()
                && $event->name === 'Ada',
        );

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0)));
        $this->app->call([$job, 'handle']);

        Event::assertDispatchedTimes(RestartStillHeld::class, 1);
    }

    private function agentNamed(string $name): Actor
    {
        return $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: $name),
        ));
    }
}
