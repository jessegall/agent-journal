<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery\Hooks;

use App\Agents\States\Delivery\StateEventDelivery;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Models\HookCall;
use App\Providers\DomainEventServiceProvider;
use App\States\Contracts\Events\Event;
use App\States\StackTransaction;
use App\Support\StackOperationDeadline;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;
use Tests\Fixtures\Domains\Tasks\States\OrdinaryTaskWatchState;
use Tests\Fixtures\Domains\Tasks\States\TaskWatchDomain;
use Tests\Fixtures\Domains\Tasks\States\TaskWatchLog;
use Tests\Fixtures\Domains\Tasks\States\TaskWatchState;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommittedHookStack;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\InstallsCommandModules;
use Tests\Deprecated\Support\TestId;

/**
 * Real task events visit every live task watch from the top of the stack, ask no agent for a turn, and each watch
 * answers the stop.
 */
#[TestsMachinery(StateEventDelivery::class)]
final class StateEventDeliveryTest extends TestCase
{
    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(TasksDomain::class);
    }

    use CommittedHookStack {
        setUpCommittedHookStack as private setUpBaseStack;
    }
    use InstallsCommandModules;

    protected function setUpCommittedHookStack(): void
    {
        $this->bootModules(TaskWatchDomain::class);

        new DomainEventServiceProvider($this->app)->boot();
        $this->setUpBaseStack();
    }

    public function test_real_task_events_visit_every_live_watch_from_the_top_and_each_watch_replies_the_stop(): void
    {
        $taskId = TestId::of(42);
        $this->journal->pushState($this->target, $this->task(42));

        $this->journal->pushState(
            $this->target,
            new TaskWatchState($taskId, 1),
        );

        $this->journal->pushState(
            $this->target,
            new OrdinaryTaskWatchState($taskId, 2),
        );

        $this->journal->pushState(
            $this->target,
            new TaskWatchState($taskId, 3),
        );

        $trace = [];
        $logger = $this->createStub(LoggerInterface::class);

        $logger->method('debug')->willReturnCallback(
            static function (string $message, array $context) use (&$trace): void {
                if ($message === 'Calling a state event method.') {
                    $trace[] = [
                        $context['event'],
                        $context['frame'],
                    ];
                }
            },
        );

        $this->app->instance(LoggerInterface::class, $logger);

        $this->dispatch(new TaskFinished(TestId::of(43), TaskStatus::Started, 'entry'));
        $this->assertSame([], $this->app->make(TaskWatchLog::class)->records);
        $this->assertDatabaseCount('turn_dispatches', 0);
        $trace = [];

        $this->dispatch(new TaskFinished($taskId, TaskStatus::Started, 'entry'));
        $this->assertDatabaseCount('turn_dispatches', 0);
        $this->dispatch(new TaskCancelled($taskId, TaskStatus::Started, 'entry'));

        $actorId = $this->target->agentId;

        $actual = $this->app->make(TaskWatchLog::class)->records;
        $this->assertSame([
            "finished/$taskId/3/$actorId",
            "finished/$taskId/2/$actorId",
            "finished/$taskId/1/$actorId",
            "cancelled/$taskId/3/$actorId",
            "cancelled/$taskId/2/$actorId",
            "cancelled/$taskId/1/$actorId",
        ], $actual);

        $this->assertDatabaseCount('turn_dispatches', 0);

        $this->assertSame(
            [
                TaskFinished::class,
                TaskFinished::class,
                TaskFinished::class,
                TaskCancelled::class,
                TaskCancelled::class,
                TaskCancelled::class,
            ],
            array_column($trace, 0),
        );

        $this->assertSame(array_slice(array_column($trace, 1), 0, 3), array_slice(array_column($trace, 1), 3));

        $this->replyStop();
        $steps = HookCall::query()->forHookId('hook-call-1')->sole()->steps->steps;

        $this->assertSame(
            [ReplyType::Delegate, ReplyType::Delegate, ReplyType::Delegate, ReplyType::Deny],
            array_column($steps, 'reply'),
        );

        $this->assertSame([1, 1, 1, 0], array_column($steps, 'contextCount'));
    }

    private function dispatch(Event $event): void
    {
        $this->app->make(StackTransaction::class)->runAdmittedForTarget(
            $this->target,
            new StackOperationDeadline(),
            fn () => $this->app->make(Dispatcher::class)->dispatch($event),
        );
    }
}
