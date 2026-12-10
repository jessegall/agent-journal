<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Hooks;

use App\Deprecated\Access\Contracts\StackAdmission;
use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Access\Dtos\TrustedEntryAuthority;
use App\Deprecated\Access\StateEvents\StateEventScope;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Actors\SystemActor;
use App\Agents\States\Delivery\StateEventDelivery;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Engine\EngineAccess;
use App\Deprecated\Support\StackOperationDeadline;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Events\Dispatcher;
use Tests\Fixtures\Hooks\AfterCommitStateEvent;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Exceptions\SimulatedFailure;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

#[TestsMachinery(StateEventScope::class)]
final class StateEventScopeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_same_object_dispatched_twice_carries_distinct_occurrences_through_outer_commit(): void
    {
        $original = TestActorFactory::stack(1, 10);
        $surrounding = TestActorFactory::stack(2, 20);
        $this->journal->actAsAgentId($original->agentId);
        $dispatcher = $this->app->make(Dispatcher::class);
        $scope = $this->app->make(StateEventScope::class);
        $database = $this->app->make(ConnectionInterface::class);
        $event = new AfterCommitStateEvent($surrounding);
        $seen = [];
        $dispatcher->listen(AfterCommitStateEvent::class, StateEventDelivery::LISTENER);
        $dispatcher->listen(AfterCommitStateEvent::class, function (AfterCommitStateEvent $received) use (
            $event,
            $scope,
            &$seen,
        ): void {
            $this->assertSame($event, $received);
            $this->assertSame(1, func_num_args());
            $seen[] = $scope->currentDispatch()->get();
        });

        $database->beginTransaction();
        $scope->admit([$original], function () use ($dispatcher, $event): void {
            $dispatcher->dispatch($event);
            $dispatcher->dispatch($event);
        });

        $this->assertSame([], $seen);
        $this->journal->actAsAgentId($surrounding->agentId);
        $scope->admit([$surrounding], fn () => $database->commit());

        $this->assertCount(2, $seen);
        $this->assertNotSame($seen[0]->id, $seen[1]->id);

        foreach ($seen as $dispatch) {
            $audience = $dispatch->audience->get();
            $this->assertSame([$original], $audience->targets);
            $this->assertSame($original->agentId, $audience->actor->actorId());
        }

        $this->assertTrue($scope->currentDispatch()->isEmpty());
    }

    public function test_a_rollback_drops_deferred_delivery_and_a_plain_dispatch_still_reaches_listeners(): void
    {
        $target = TestActorFactory::stack(1, 10);
        $this->journal->actAsAgentId($target->agentId);
        $dispatcher = $this->app->make(Dispatcher::class);
        $scope = $this->app->make(StateEventScope::class);
        $database = $this->app->make(ConnectionInterface::class);
        $seen = [];
        $dispatcher->listen(AfterCommitStateEvent::class, StateEventDelivery::LISTENER);
        $dispatcher->listen(AfterCommitStateEvent::class, function () use ($scope, &$seen): void {
            $seen[] = $scope->currentDispatch()->get();
        });

        $database->beginTransaction();
        $event = new AfterCommitStateEvent($target);
        $scope->admit([$target], fn () => $dispatcher->dispatch($event));
        $database->rollBack();
        $this->assertSame([], $seen);

        $dispatcher->dispatch($event);

        $this->assertCount(1, $seen);
        $this->assertTrue($seen[0]->audience->isEmpty());
        $this->assertTrue($scope->currentDispatch()->isEmpty());
    }

    public function test_engine_admission_captures_only_its_frame_grant_and_maintenance_has_no_target(): void
    {
        $access = $this->app->make(EngineAccess::class);
        $this->app->make(CurrentActorSetter::class)->set(new SystemActor(), new TrustedEntryAuthority('engine tick'));
        $admission = $this->app->make(StackAdmission::class);
        $scope = $this->app->make(StateEventScope::class);
        $dispatcher = $this->app->make(Dispatcher::class);
        $seen = [];
        $dispatcher->listen(NoteWritten::class, StateEventDelivery::LISTENER);
        $dispatcher->listen(NoteWritten::class, function () use ($scope, &$seen): void {
            $seen[] = $scope->currentDispatch()->get();
        });
        $target = TestActorFactory::stack(1, 10);
        $dispatch = fn () => $dispatcher->dispatch(new NoteWritten());

        $deliver = fn () => $admission->admitCaller(new StackOperationDeadline(), $dispatch);
        $access->withinGrant(new FrameGrant($target, 'frame-id'), $deliver);
        $access->withinCleanup('test', $deliver);

        $this->assertCount(2, $seen);
        $this->assertSame([$target], $seen[0]->audience->get()->targets);
        $this->assertTrue($seen[1]->audience->isEmpty());
        $this->assertTrue($scope->currentDispatch()->isEmpty());
    }

    public function test_a_failing_nested_frame_grant_restores_the_surrounding_grant(): void
    {
        $access = $this->app->make(EngineAccess::class);
        $target = new StackTarget($this->journal->localAgentId('Ada'), TestId::of(10));

        $access->withinCleanup('outer', function () use ($access, $target): void {
            try {
                $access->withinFrameGrant(new FrameGrant($target, 'frame'), function () use ($access, $target): void {
                    $access->assertTargetGranted($target);

                    throw SimulatedFailure::of('The frame operation failed.');
                });
            } catch (SimulatedFailure) {
                $this->assertTrue($access->allowsCleanup('outer'));
                $this->assertTrue($access->frameGrantFor(new SystemActor())->isEmpty());
            }
        });

        $this->assertFalse($access->allowsCleanup('outer'));
    }
}
